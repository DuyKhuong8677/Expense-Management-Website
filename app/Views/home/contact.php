<?php /* Liên hệ, góp ý */ ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <h1 class="mb-2 text-center">Liên hệ và góp ý</h1>
            <p class="text-muted text-center mb-4">Bạn gặp lỗi hoặc có đề xuất tính năng mới? Hãy để lại tin nhắn cho chúng tôi.</p>
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <form method="post" action="<?= url('lien-he') ?>" novalidate data-validate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="name">Họ và tên</label>
                            <input class="form-control<?= has_error('name') ?>" id="name" data-rules="required|max:100|name" data-label="Họ tên" name="name" value="<?= old('name', \App\Core\Auth::user()['full_name'] ?? '') ?>" placeholder="VD: Nguyễn Văn A" required maxlength="100">
                            <?= error_for('name') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">Địa chỉ email</label>
                            <input class="form-control<?= has_error('email') ?>" id="email" data-rules="required|email|max:191" data-label="Email" name="email" type="email" value="<?= old('email', \App\Core\Auth::user()['email'] ?? '') ?>" placeholder="name@example.com" required>
                            <?= error_for('email') ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="rating">Bạn đánh giá website thế nào? <span class="text-muted fw-normal">(không bắt buộc)</span></label>
                            <select class="form-select<?= has_error('rating') ?>" id="rating" name="rating">
                                <option value="">Chưa đánh giá</option>
                                <?php foreach ([5 => 'Rất tốt', 4 => 'Tốt', 3 => 'Bình thường', 2 => 'Chưa tốt', 1 => 'Tệ'] as $star => $text): ?>
                                    <option value="<?= $star ?>"<?= (string)($_SESSION['old']['rating'] ?? '') === (string)$star ? ' selected' : '' ?>><?= $star ?> sao, <?= e($text) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= error_for('rating') ?>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="content">Nội dung góp ý</label>
                            <textarea class="form-control<?= has_error('content') ?>" id="content" data-rules="required|min:10|max:2000" data-label="Nội dung góp ý" name="content" rows="5" placeholder="Mô tả chi tiết ý kiến hoặc lỗi bạn gặp phải..." required><?= old('content') ?></textarea>
                            <?= error_for('content') ?>
                        </div>
                        <button class="btn btn-primary w-100" type="submit"><i class="ph ph-paper-plane-tilt" aria-hidden="true"></i> Gửi góp ý</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
