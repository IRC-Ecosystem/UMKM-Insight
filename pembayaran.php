<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

requireRole('client');

$paymentData = (new App\Controllers\SubscriptionController($pdo))->checkout($_SESSION, $_POST);
extract($paymentData);

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="main-content animated-bg">
    <div style="max-width:600px; margin:0 auto; padding-top:40px;">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-extrabold text-slate-800 dark:text-white mb-2">Checkout Premium</h1>
            <p class="text-slate-500">Ajukan pembayaran SmartBank untuk paket Premium 30 hari.</p>
        </div>

        <?php if ($message): ?>
            <div class="toast toast-success mb-6" style="position:static;"><?php echo htmlspecialchars($message); ?></div>
        <?php elseif ($error): ?>
            <div class="toast toast-error mb-6" style="position:static;"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 p-8">
            <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-700 pb-4 mb-6">
                <div>
                    <h3 class="font-bold text-lg">Paket Premium</h3>
                    <p class="text-sm text-slate-500">Masa aktif 30 hari</p>
                </div>
                <p class="text-2xl font-black text-brand-600">Rp 99.000</p>
            </div>

            <p class="text-sm text-slate-500 mb-6">Permintaan dicatat sebagai pending. Akun berubah menjadi Premium hanya setelah pembayaran terverifikasi.</p>

            <form method="POST">
                <button type="submit" name="pay_smartbank" class="btn bg-blue-600 hover:bg-blue-700 text-white w-full py-3 font-bold">
                    <i class="ph-fill ph-bank"></i> Ajukan Pembayaran SmartBank
                </button>
            </form>

            <div class="text-center mt-6 pt-4 border-t border-slate-100 dark:border-slate-700">
                <a href="langganan.php" class="text-brand-600 text-sm font-bold hover:underline">Gunakan transfer manual</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
