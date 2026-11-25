<?php
/**
 * Tin nhắn: cột trái là danh sách cuộc trò chuyện, cột phải là khung chat đang mở.
 * Biến: $conversations, $friends, $userId, $active (null nếu chưa mở cuộc nào),
 *       và khi có $active: $messages, $hasOlder, $members, $addable, $isOwner, $canSend.
 * Tin nhắn mới do chat.js lấy về mỗi vài giây; HTML tin nhắn ở đây và trong chat.js phải khớp nhau.
 */
$oldForm = $_SESSION['old']['_form'] ?? '';
$groupOld = fn ($k) => $oldForm === 'group' ? old($k) : '';
$groupPicked = $oldForm === 'group' ? array_map('intval', (array)($_SESSION['old']['member_ids'] ?? [])) : [];

$convName = fn (array $c) => $c['type'] === 'group' ? ($c['name'] ?: 'Nhóm chat') : ($c['other_name'] ?: 'Người dùng');
$initial = fn (string $s) => e(mb_strtoupper(mb_substr($s, 0, 1)));
$listTime = function (?string $at): string {
    if (!$at) {
        return '';
    }
    $t = strtotime($at);
    return date('Y-m-d', $t) === date('Y-m-d') ? date('H:i', $t) : date('d/m', $t);
};
?>
<div class="chat-shell<?= $active ? ' has-active' : '' ?>">
    <!-- Danh sách cuộc trò chuyện -->
    <aside class="chat-list card" aria-label="Danh sách cuộc trò chuyện">
        <div class="chat-list-head">
            <h2 class="h4 mb-0">Tin nhắn</h2>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#startModal">
                    <i class="ph ph-chat-circle-dots" aria-hidden="true"></i> <span>Nhắn bạn</span>
                </button>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#groupModal">
                    <i class="ph ph-users-three" aria-hidden="true"></i> <span>Tạo nhóm</span>
                </button>
            </div>
        </div>

        <?php if (!$conversations): ?>
            <div class="chat-empty p-4 text-center text-muted">
                <div class="empty-icon-wrap mx-auto mb-3"><i class="ph ph-chats-circle" aria-hidden="true"></i></div>
                <p class="mb-0">Chưa có cuộc trò chuyện nào. Bấm "Nhắn bạn" để bắt đầu.</p>
            </div>
        <?php endif; ?>

        <ul class="chat-items list-unstyled mb-0">
            <?php foreach ($conversations as $c):
                $name = $convName($c);
                $isActive = $active && (int)$active['id'] === (int)$c['id'];
                $preview = $c['last_body'] !== null
                    ? ((int)$c['last_sender_id'] === $userId ? 'Bạn: ' : '') . mb_strimwidth(str_replace("\n", ' ', $c['last_body']), 0, 60, '…')
                    : 'Chưa có tin nhắn';
                ?>
                <li>
                    <a class="chat-item<?= $isActive ? ' active' : '' ?>" href="<?= url('tin-nhan/' . (int)$c['id']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                        <span class="avatar chat-avatar<?= $c['type'] === 'group' ? ' is-group' : '' ?>">
                            <?php if ($c['type'] === 'group'): ?>
                                <i class="ph ph-users-three" aria-hidden="true"></i>
                            <?php else: ?>
                                <?= avatar_inner(['avatar' => $c['other_avatar'], 'full_name' => $name]) ?>
                            <?php endif; ?>
                        </span>
                        <span class="chat-item-body">
                            <span class="chat-item-top">
                                <span class="chat-item-name"><?= e($name) ?></span>
                                <span class="chat-item-time"><?= e($listTime($c['last_message_at'])) ?></span>
                            </span>
                            <span class="chat-item-preview<?= (int)$c['unread'] > 0 ? ' is-unread' : '' ?>"><?= e($preview) ?></span>
                        </span>
                        <?php if ((int)$c['unread'] > 0): ?>
                            <span class="chat-unread" aria-label="<?= (int)$c['unread'] ?> tin chưa đọc"><?= (int)$c['unread'] > 99 ? '99+' : (int)$c['unread'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <!-- Khung chat -->
    <section class="chat-pane card" aria-label="Khung trò chuyện">
        <?php if (!$active): ?>
            <div class="chat-placeholder">
                <div class="empty-icon-wrap mx-auto mb-3"><i class="ph ph-chat-circle-text" aria-hidden="true"></i></div>
                <h2 class="h3">Chọn một cuộc trò chuyện</h2>
                <p class="text-muted mb-0">Hoặc bấm "Nhắn bạn" để nhắn tin với bạn bè, "Tạo nhóm" để lập nhóm chat.</p>
            </div>
        <?php else:
            $title = $convName($active);
            $isGroup = $active['type'] === 'group';
            $lastDate = '';
            ?>
            <header class="chat-head">
                <a class="btn btn-sm btn-outline-secondary btn-icon-sm chat-back" href="<?= url('tin-nhan') ?>" aria-label="Quay lại danh sách"><i class="ph ph-arrow-left" aria-hidden="true"></i></a>
                <span class="avatar chat-avatar<?= $isGroup ? ' is-group' : '' ?>">
                    <?php if ($isGroup): ?>
                        <i class="ph ph-users-three" aria-hidden="true"></i>
                    <?php else: ?>
                        <?= avatar_inner(['avatar' => $active['other_avatar'], 'full_name' => $title]) ?>
                    <?php endif; ?>
                </span>
                <div class="flex-fill min-w-0">
                    <div class="fw-semibold text-truncate"><?= e($title) ?></div>
                    <div class="small text-muted"><?= $isGroup ? count($members) . ' thành viên' : 'Bạn bè' ?></div>
                </div>
                <?php if ($isGroup): ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary btn-icon-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tùy chọn nhóm">
                            <i class="ph ph-dots-three-vertical" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#membersModal"><i class="ph ph-users" aria-hidden="true"></i> <span>Thành viên và cài đặt</span></button></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form method="post" action="<?= url('tin-nhan/' . (int)$active['id'] . '/roi') ?>" data-confirm="Rời nhóm <?= e($title) ?>?">
                                    <?= csrf_field() ?>
                                    <button class="dropdown-item text-danger" type="submit"><i class="ph ph-sign-out" aria-hidden="true"></i> <span>Rời nhóm</span></button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </header>

            <div class="chat-messages" id="chatMessages" tabindex="0" role="log" aria-live="polite" aria-label="Tin nhắn"
                 data-conversation="<?= (int)$active['id'] ?>" data-me="<?= (int)$userId ?>" data-group="<?= $isGroup ? '1' : '0' ?>"
                 data-last-id="<?= $messages ? (int)end($messages)['id'] : 0 ?>" data-first-id="<?= $messages ? (int)$messages[0]['id'] : 0 ?>"
                 data-has-older="<?= $hasOlder ? '1' : '0' ?>">
                <?php if ($hasOlder): ?>
                    <button class="btn btn-sm btn-outline-secondary chat-older" type="button" id="chatOlder">Xem tin cũ hơn</button>
                <?php endif; ?>
                <?php if (!$messages): ?>
                    <p class="chat-hint text-muted text-center my-auto" id="chatHint">Chưa có tin nhắn nào. Hãy nói lời chào!</p>
                <?php endif; ?>
                <?php foreach ($messages as $m):
                    $mine = (int)$m['sender_id'] === $userId;
                    $day = date('d/m/Y', strtotime($m['created_at']));
                    ?>
                    <?php if ($day !== $lastDate): $lastDate = $day; ?>
                        <div class="chat-day"><?= e($day) ?></div>
                    <?php endif; ?>
                    <div class="chat-msg <?= $mine ? 'mine' : 'other' ?>" data-id="<?= (int)$m['id'] ?>" data-date="<?= e($day) ?>">
                        <?php if ($isGroup && !$mine): ?><div class="chat-sender"><?= e($m['sender_name']) ?></div><?php endif; ?>
                        <div class="chat-bubble"><?= e($m['body']) ?></div>
                        <div class="chat-time"><?= e(date('H:i', strtotime($m['created_at']))) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($canSend): ?>
                <form class="chat-form" id="chatForm" method="post" action="<?= url('tin-nhan/' . (int)$active['id'] . '/gui') ?>">
                    <?= csrf_field() ?>
                    <label class="visually-hidden" for="chatBody">Nội dung tin nhắn</label>
                    <textarea class="form-control" id="chatBody" name="body" rows="1" maxlength="2000" placeholder="Nhập tin nhắn..." title="Enter để gửi, Shift+Enter xuống dòng" required></textarea>
                    <button class="btn btn-primary" type="submit" aria-label="Gửi"><i class="ph ph-paper-plane-tilt" aria-hidden="true"></i></button>
                </form>
            <?php else: ?>
                <div class="chat-form chat-locked text-muted small">Hai bạn không còn là bạn bè nên không nhắn thêm được. Lịch sử trò chuyện vẫn được giữ lại.</div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<!-- Chọn bạn để nhắn tin -->
<div class="modal fade" id="startModal" tabindex="-1" aria-labelledby="startModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h3 mb-0" id="startModalTitle">Nhắn tin cho bạn bè</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <?php if (!$friends): ?>
                    <p class="text-muted mb-0">Bạn chưa có bạn bè nào. <a href="<?= url('ban-be') ?>">Kết bạn bằng email</a> trước nhé.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        <?php foreach ($friends as $f): ?>
                            <li>
                                <form method="post" action="<?= url('tin-nhan/bat-dau') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="friend_id" value="<?= (int)$f['id'] ?>">
                                    <button class="chat-friend-btn" type="submit">
                                        <span class="avatar"><?= avatar_inner($f) ?></span>
                                        <span class="flex-fill min-w-0 text-start">
                                            <span class="d-block fw-semibold text-truncate"><?= e($f['full_name']) ?></span>
                                            <span class="d-block small text-muted text-truncate"><?= e($f['email']) ?></span>
                                        </span>
                                        <i class="ph ph-chat-circle-dots" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tạo nhóm chat -->
<div class="modal fade" id="groupModal" tabindex="-1" aria-labelledby="groupModalTitle" aria-hidden="true"<?= $oldForm === 'group' ? ' data-open-on-load="1"' : '' ?>>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="post" action="<?= url('tin-nhan/nhom') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title h3 mb-0" id="groupModalTitle">Tạo nhóm chat</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="groupName">Tên nhóm</label>
                    <input class="form-control<?= $oldForm === 'group' ? has_error('name') : '' ?>" id="groupName" name="name" maxlength="100" value="<?= $groupOld('name') ?>" placeholder="VD: Hội đi Đà Lạt" required>
                    <?= $oldForm === 'group' ? error_for('name') : '' ?>
                </div>
                <div>
                    <span class="form-label d-block">Chọn thành viên (ít nhất 2 người bạn)</span>
                    <?php if (!$friends): ?>
                        <p class="text-muted small mb-0">Bạn chưa có bạn bè nào để lập nhóm.</p>
                    <?php else: ?>
                        <div class="d-grid gap-1">
                            <?php foreach ($friends as $f): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="member_ids[]" id="gm<?= (int)$f['id'] ?>" value="<?= (int)$f['id'] ?>"<?= in_array((int)$f['id'], $groupPicked, true) ? ' checked' : '' ?>>
                                    <label class="form-check-label" for="gm<?= (int)$f['id'] ?>"><?= e($f['full_name']) ?> <span class="text-muted small"><?= e($f['email']) ?></span></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?= $oldForm === 'group' ? error_for('member_ids') : '' ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary px-4">Tạo nhóm</button>
            </div>
        </form>
    </div>
</div>

<?php if ($active && $active['type'] === 'group'): ?>
    <!-- Thành viên và cài đặt nhóm -->
    <div class="modal fade" id="membersModal" tabindex="-1" aria-labelledby="membersModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h3 mb-0" id="membersModalTitle">Nhóm: <?= e($convName($active)) ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body d-grid gap-4">
                    <?php if ($isOwner): ?>
                        <form class="d-flex gap-2" method="post" action="<?= url('tin-nhan/' . (int)$active['id'] . '/doi-ten') ?>">
                            <?= csrf_field() ?>
                            <label class="visually-hidden" for="renameGroup">Tên nhóm</label>
                            <input class="form-control" id="renameGroup" name="name" maxlength="100" value="<?= e($convName($active)) ?>" required>
                            <button class="btn btn-outline-primary text-nowrap" type="submit">Đổi tên</button>
                        </form>
                    <?php endif; ?>

                    <div>
                        <h3 class="h4 mb-2">Thành viên <span class="badge bg-light text-secondary border"><?= count($members) ?></span></h3>
                        <ul class="list-unstyled mb-0 d-grid gap-2">
                            <?php foreach ($members as $m): ?>
                                <li class="d-flex align-items-center gap-2 border rounded p-2">
                                    <span class="avatar"><?= avatar_inner($m) ?></span>
                                    <div class="flex-fill min-w-0">
                                        <div class="fw-semibold text-truncate"><?= e($m['full_name']) ?><?= (int)$m['id'] === $userId ? ' (bạn)' : '' ?></div>
                                        <div class="small text-muted text-truncate"><?= e($m['email']) ?></div>
                                    </div>
                                    <?php if ($m['is_owner']): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Trưởng nhóm</span>
                                    <?php elseif ($isOwner): ?>
                                        <form method="post" action="<?= url('tin-nhan/' . (int)$active['id'] . '/thanh-vien/' . (int)$m['id'] . '/xoa') ?>"
                                              data-confirm="Mời <?= e($m['full_name']) ?> ra khỏi nhóm?">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-secondary btn-icon-sm" type="submit" aria-label="Mời <?= e($m['full_name']) ?> ra khỏi nhóm" title="Mời ra khỏi nhóm"><i class="ph ph-user-minus" aria-hidden="true"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div>
                        <h3 class="h4 mb-2">Thêm bạn của bạn vào nhóm</h3>
                        <?php if (!$addable): ?>
                            <p class="text-muted small mb-0">Tất cả bạn bè của bạn đã ở trong nhóm này.</p>
                        <?php else: ?>
                            <form method="post" action="<?= url('tin-nhan/' . (int)$active['id'] . '/thanh-vien') ?>">
                                <?= csrf_field() ?>
                                <div class="d-grid gap-1 mb-3">
                                    <?php foreach ($addable as $f): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="member_ids[]" id="am<?= (int)$f['id'] ?>" value="<?= (int)$f['id'] ?>">
                                            <label class="form-check-label" for="am<?= (int)$f['id'] ?>"><?= e($f['full_name']) ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button class="btn btn-primary" type="submit"><i class="ph ph-user-plus" aria-hidden="true"></i> <span>Thêm vào nhóm</span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
