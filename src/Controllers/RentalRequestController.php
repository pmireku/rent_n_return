<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Controller;
use App\Database;

class RentalRequestController extends Controller
{
    public function create(array $params): void
    {
        $user = Auth::user($this->config);
        if (!$user) {
            $this->redirect('/login');
            return;
        }
        $listingId = (int) ($params['id'] ?? 0);
        $startDate = trim((string) ($_POST['start_date'] ?? ''));
        $endDate = trim((string) ($_POST['end_date'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        if ($listingId <= 0 || $startDate === '' || $endDate === '') {
            $_SESSION['request_error'] = 'Please provide start and end dates.';
            $this->redirect('/listings');
            return;
        }
        $pdo = Database::get($this->config);
        $stmt = $pdo->prepare('SELECT id, user_id FROM listings WHERE id = ? AND published = 1');
        $stmt->execute([$listingId]);
        $listing = $stmt->fetch();
        if (!$listing) {
            $_SESSION['request_error'] = 'Listing not found.';
            $this->redirect('/listings');
            return;
        }
        if ((int) $listing['user_id'] === (int) $user['id']) {
            $_SESSION['request_error'] = 'You cannot request to rent your own listing.';
            $this->redirect('/listings');
            return;
        }
        $start = \DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
        $end = \DateTimeImmutable::createFromFormat('Y-m-d', $endDate);
        if (!$start || !$end || $start > $end) {
            $_SESSION['request_error'] = 'Invalid date range.';
            $slugStmt = $pdo->prepare('SELECT slug FROM listings WHERE id = ?');
            $slugStmt->execute([$listingId]);
            $slugRow = $slugStmt->fetch();
            $this->redirect('/listings/' . ($slugRow['slug'] ?? ''));
            return;
        }
        $stmt = $pdo->prepare('
            INSERT INTO rental_requests (listing_id, renter_id, start_date, end_date, message, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$listingId, $user['id'], $startDate, $endDate, $message ?: null, 'pending']);
        $_SESSION['request_success'] = 'Request sent. The owner will respond shortly.';
        $slug = $pdo->prepare('SELECT slug FROM listings WHERE id = ?');
        $slug->execute([$listingId]);
        $s = $slug->fetch();
        $this->redirect('/listings/' . ($s['slug'] ?? ''));
    }

    public function myRequests(array $params = []): void
    {
        $user = Auth::user($this->config);
        if (!$user) {
            $this->redirect('/login');
            return;
        }
        $pdo = Database::get($this->config);
        $stmt = $pdo->prepare('
            SELECT r.*, l.title AS listing_title, l.slug AS listing_slug, u.name AS owner_name
            FROM rental_requests r
            JOIN listings l ON l.id = r.listing_id
            JOIN users u ON u.id = l.user_id
            WHERE r.renter_id = ?
            ORDER BY r.created_at DESC
        ');
        $stmt->execute([$user['id']]);
        $requests = $stmt->fetchAll();
        $success = $_SESSION['request_success'] ?? null;
        $error = $_SESSION['request_error'] ?? null;
        unset($_SESSION['request_success'], $_SESSION['request_error']);
        include $this->config['base_path'] . '/templates/requests/my.php';
    }

    public function accept(array $params): void
    {
        $user = Auth::user($this->config);
        if (!$user) {
            $this->redirect('/login');
            return;
        }
        $requestId = (int) ($params['id'] ?? 0);
        $pdo = Database::get($this->config);
        $stmt = $pdo->prepare('
            SELECT r.id, r.listing_id, r.renter_id, r.start_date, r.end_date
            FROM rental_requests r
            JOIN listings l ON l.id = r.listing_id
            WHERE r.id = ? AND l.user_id = ? AND r.status = ?
        ');
        $stmt->execute([$requestId, $user['id'], 'pending']);
        $req = $stmt->fetch();
        if (!$req) {
            $_SESSION['request_error'] = 'Request not found or already responded.';
            $this->redirect('/dashboard');
            return;
        }
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE rental_requests SET status = ?, responded_at = NOW() WHERE id = ?')->execute(['accepted', $requestId]);
            $pdo->prepare('
                INSERT INTO bookings (rental_request_id, listing_id, renter_id, owner_id, start_date, end_date, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ')->execute([$requestId, $req['listing_id'], $req['renter_id'], $user['id'], $req['start_date'], $req['end_date'], 'accepted']);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            $_SESSION['request_error'] = 'Could not accept request.';
        }
        $_SESSION['request_success'] = 'Request accepted. It is now a booking.';
        $this->redirect('/dashboard');
    }

    public function decline(array $params): void
    {
        $user = Auth::user($this->config);
        if (!$user) {
            $this->redirect('/login');
            return;
        }
        $requestId = (int) ($params['id'] ?? 0);
        $pdo = Database::get($this->config);
        $stmt = $pdo->prepare('
            SELECT r.id FROM rental_requests r
            JOIN listings l ON l.id = r.listing_id
            WHERE r.id = ? AND l.user_id = ? AND r.status = ?
        ');
        $stmt->execute([$requestId, $user['id'], 'pending']);
        if (!$stmt->fetch()) {
            $_SESSION['request_error'] = 'Request not found or already responded.';
            $this->redirect('/dashboard');
            return;
        }
        $pdo->prepare('UPDATE rental_requests SET status = ?, responded_at = NOW() WHERE id = ?')->execute(['declined', $requestId]);
        $_SESSION['request_success'] = 'Request declined.';
        $this->redirect('/dashboard');
    }
}
