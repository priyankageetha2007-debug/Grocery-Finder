<?php
/**
 * Contact & Support Form Page
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';

    if ($name === '' || $email === '' || $message === '') {
        setFlash('danger', 'Please complete all required fields.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setFlash('danger', 'Please enter a valid email address.');
    } else {
        setFlash('info', 'Thank you ' . $name . '. This demonstration form does not send or store messages. Please contact a store employee for support.');
    }

    header('Location: contact.php');
    exit;
}
?>

<div class="row justify-content-center py-3">
  <div class="col-lg-8">
    <div class="clay-card">
      <h2 class="fw-bold text-dark mb-2"><i class="fa-solid fa-envelope text-success me-2"></i> Contact Supermarket Support</h2>
      <p class="text-muted mb-4">This is a demonstration contact form. Messages are not sent or stored. For help with product availability or store locations, please contact a store employee.</p>

      <form action="contact.php" method="POST">
        <?= csrfField() ?>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Your Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control clay-input" placeholder="e.g. Jane Smith" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Your Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control clay-input" placeholder="e.g. jane@example.com" required>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">Subject</label>
          <input type="text" name="subject" class="form-control clay-input" placeholder="e.g. Product Stock Inquiry">
        </div>

        <div class="mb-4">
          <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
          <textarea name="message" class="form-control clay-input" rows="5" placeholder="Type your message or inquiry here..." required></textarea>
        </div>

        <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center">
          <i class="fa-solid fa-paper-plane me-2"></i> Submit Demo Form
        </button>
      </form>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
