<?php
namespace App\Models;

use App\Core\Database;

/**
 * Chuyến đi nhóm: bảng trips, trip_members, trip_contributions, trip_expenses, trip_expense_shares, trip_repayments.
 *
 * Cách tính tiền (mọi số đều là số nguyên đồng):
 *   phải chịu   = tổng phần của người đó trong các khoản chi
 *   chênh lệch  = góp quỹ + tự trả − phải chịu + đã trả lại − đã nhận lại
 *                 (dương: được nhận lại, âm: phải đưa thêm; chỉ tính khoản trả lại đã được người nhận xác nhận)
 *   quỹ còn dư  = tổng góp − tổng chi từ quỹ, đang nằm ở trưởng đoàn nên trừ vào chênh lệch của trưởng đoàn.
 * Vì tổng các phần chịu = tổng khoản chi, và mỗi khoản trả lại cộng cho người này bao nhiêu thì trừ người kia
 * bấy nhiêu, nên tổng chênh lệch của cả nhóm luôn bằng 0.
 */
class Trip
{
    // ---- Chuyến đi ----

    /** Các chuyến người này đã tham gia, mới nhất trước, kèm số người và tổng chi */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            "SELECT t.id, t.name, t.start_date, t.end_date, t.status, t.owner_id, o.full_name AS owner_name,
                    (SELECT COUNT(*) FROM trip_members x WHERE x.trip_id = t.id AND x.status = 'joined') AS member_count,
                    COALESCE((SELECT SUM(e.amount) FROM trip_expenses e WHERE e.trip_id = t.id), 0) AS total_expense
             FROM trips t
             JOIN trip_members m ON m.trip_id = t.id AND m.user_id = ? AND m.status = 'joined'
             JOIN users o ON o.id = t.owner_id
             ORDER BY t.start_date DESC, t.id DESC",
            [$userId]
        );
    }

    /** Lấy chuyến nếu người này là thành viên đã tham gia; ngược lại trả về null (để trả 404) */
    public static function findForMember(int $id, int $userId): ?array
    {
        return Database::fetch(
            "SELECT t.*, o.full_name AS owner_name
             FROM trips t
             JOIN trip_members m ON m.trip_id = t.id AND m.user_id = ? AND m.status = 'joined'
             JOIN users o ON o.id = t.owner_id
             WHERE t.id = ?",
            [$userId, $id]
        );
    }

    /** Tạo chuyến và đưa người tạo vào làm thành viên (trưởng đoàn) */
    public static function create(int $ownerId, string $name, string $startDate, ?string $endDate): int
    {
        return Database::transaction(function () use ($ownerId, $name, $startDate, $endDate) {
            $tripId = Database::insert(
                'INSERT INTO trips (owner_id, name, start_date, end_date) VALUES (?, ?, ?, ?)',
                [$ownerId, trim($name), $startDate, $endDate]
            );
            Database::insert(
                "INSERT INTO trip_members (trip_id, user_id, status, invited_by) VALUES (?, ?, 'joined', ?)",
                [$tripId, $ownerId, $ownerId]
            );
            return $tripId;
        });
    }

    /** Xóa chuyến chưa chốt (kéo theo thành viên, góp quỹ, khoản chi nhờ ON DELETE CASCADE) */
    public static function delete(int $id): void
    {
        Database::query("DELETE FROM trips WHERE id = ? AND status = 'open'", [$id]);
    }

    /** Khóa dòng chuyến trong transaction và kiểm tra còn mở, để không ghi thêm vào chuyến vừa được chốt */
    private static function lockOpen(int $tripId): bool
    {
        $row = Database::fetch('SELECT status FROM trips WHERE id = ? FOR UPDATE', [$tripId]);
        return $row !== null && $row['status'] === 'open';
    }

    // ---- Thành viên ----

    /** Mọi thành viên (cả người đang được mời), trưởng đoàn đứng đầu */
    public static function members(int $tripId): array
    {
        return Database::fetchAll(
            'SELECT m.id AS member_id, m.user_id, m.status, m.transaction_id, u.full_name, u.email,
                    (t.owner_id = m.user_id) AS is_owner
             FROM trip_members m
             JOIN trips t ON t.id = m.trip_id
             JOIN users u ON u.id = m.user_id
             WHERE m.trip_id = ?
             ORDER BY is_owner DESC, m.status = \'joined\' DESC, m.id',
            [$tripId]
        );
    }

    public static function findMember(int $memberId): ?array
    {
        return Database::fetch(
            'SELECT m.id, m.trip_id, m.user_id, m.status, t.owner_id
             FROM trip_members m JOIN trips t ON t.id = m.trip_id WHERE m.id = ?',
            [$memberId]
        );
    }

    /** Dòng thành viên của một người trong chuyến (joined hoặc invited), null nếu chưa liên quan */
    public static function memberOf(int $tripId, int $userId): ?array
    {
        return Database::fetch('SELECT id, status FROM trip_members WHERE trip_id = ? AND user_id = ?', [$tripId, $userId]);
    }

    public static function addMember(int $tripId, int $userId, string $status, int $invitedBy): void
    {
        Database::insert(
            'INSERT INTO trip_members (trip_id, user_id, status, invited_by) VALUES (?, ?, ?, ?)',
            [$tripId, $userId, $status === 'joined' ? 'joined' : 'invited', $invitedBy]
        );
    }

    /** Người này đã có tiền liên quan trong chuyến (góp quỹ, tự trả, có phần chịu hoặc trả tiền lại) thì không được bỏ */
    public static function hasMoney(int $tripId, int $userId): bool
    {
        $row = Database::fetch(
            'SELECT (SELECT COUNT(*) FROM trip_contributions WHERE trip_id = ? AND user_id = ?)
                  + (SELECT COUNT(*) FROM trip_expenses WHERE trip_id = ? AND paid_by = ?)
                  + (SELECT COUNT(*) FROM trip_expense_shares s JOIN trip_expenses e ON e.id = s.expense_id
                     WHERE e.trip_id = ? AND s.user_id = ?)
                  + (SELECT COUNT(*) FROM trip_repayments WHERE trip_id = ? AND (from_user = ? OR to_user = ?)) AS n',
            [$tripId, $userId, $tripId, $userId, $tripId, $userId, $tripId, $userId, $userId]
        );
        return (int)$row['n'] > 0;
    }

    public static function removeMember(int $memberId): void
    {
        Database::query('DELETE FROM trip_members WHERE id = ?', [$memberId]);
    }

    // ---- Lời mời vào chuyến ----

    /** Lời mời vào chuyến đang chờ người này trả lời */
    public static function invitationsFor(int $userId): array
    {
        return Database::fetchAll(
            "SELECT m.id, m.created_at, t.name, t.start_date, t.end_date, inv.full_name AS inviter_name
             FROM trip_members m
             JOIN trips t ON t.id = m.trip_id
             JOIN users inv ON inv.id = m.invited_by
             WHERE m.user_id = ? AND m.status = 'invited' AND t.status = 'open'
             ORDER BY m.created_at DESC, m.id DESC",
            [$userId]
        );
    }

    public static function countInvitations(int $userId): int
    {
        return (int)Database::fetch(
            "SELECT COUNT(*) AS n FROM trip_members m JOIN trips t ON t.id = m.trip_id
             WHERE m.user_id = ? AND m.status = 'invited' AND t.status = 'open'",
            [$userId]
        )['n'];
    }

    /** Đồng ý lời mời; trả về id chuyến để chuyển tới, hoặc null nếu không hợp lệ */
    public static function acceptInvitation(int $memberId, int $userId): ?int
    {
        $row = Database::fetch(
            "SELECT m.trip_id FROM trip_members m JOIN trips t ON t.id = m.trip_id
             WHERE m.id = ? AND m.user_id = ? AND m.status = 'invited' AND t.status = 'open'",
            [$memberId, $userId]
        );
        if (!$row) {
            return null;
        }
        Database::query("UPDATE trip_members SET status = 'joined' WHERE id = ? AND user_id = ?", [$memberId, $userId]);
        return (int)$row['trip_id'];
    }

    public static function declineInvitation(int $memberId, int $userId): bool
    {
        return Database::query(
            "DELETE FROM trip_members WHERE id = ? AND user_id = ? AND status = 'invited'",
            [$memberId, $userId]
        )->rowCount() > 0;
    }

    // ---- Góp quỹ ----

    public static function contributions(int $tripId): array
    {
        return Database::fetchAll(
            'SELECT c.id, c.user_id, c.amount, c.note, c.created_by, c.created_at, u.full_name
             FROM trip_contributions c JOIN users u ON u.id = c.user_id
             WHERE c.trip_id = ? ORDER BY c.created_at DESC, c.id DESC',
            [$tripId]
        );
    }

    public static function findContribution(int $id): ?array
    {
        return Database::fetch(
            'SELECT c.id, c.trip_id, c.created_by, t.owner_id, t.status
             FROM trip_contributions c JOIN trips t ON t.id = c.trip_id WHERE c.id = ?',
            [$id]
        );
    }

    /** Ghi một lần góp quỹ. Trả về false nếu chuyến đã chốt */
    public static function addContribution(int $tripId, int $userId, int $amount, ?string $note, int $createdBy): bool
    {
        return Database::transaction(function () use ($tripId, $userId, $amount, $note, $createdBy) {
            if (!self::lockOpen($tripId)) {
                return false;
            }
            Database::insert(
                'INSERT INTO trip_contributions (trip_id, user_id, amount, note, created_by) VALUES (?, ?, ?, ?, ?)',
                [$tripId, $userId, $amount, $note !== null && $note !== '' ? trim($note) : null, $createdBy]
            );
            return true;
        });
    }

    public static function deleteContribution(int $id): void
    {
        Database::query('DELETE FROM trip_contributions WHERE id = ?', [$id]);
    }

    // ---- Khoản chi ----

    /** Khoản chi kèm tên người trả và danh sách người cùng chịu (khóa 'shares': user_id, full_name, amount) */
    public static function expenses(int $tripId): array
    {
        $rows = Database::fetchAll(
            'SELECT e.id, e.paid_by, e.amount, e.note, e.spent_date, e.created_by, p.full_name AS payer_name
             FROM trip_expenses e LEFT JOIN users p ON p.id = e.paid_by
             WHERE e.trip_id = ? ORDER BY e.spent_date DESC, e.id DESC',
            [$tripId]
        );
        $shares = Database::fetchAll(
            'SELECT s.expense_id, s.user_id, s.amount, u.full_name
             FROM trip_expense_shares s
             JOIN trip_expenses e ON e.id = s.expense_id
             JOIN users u ON u.id = s.user_id
             WHERE e.trip_id = ? ORDER BY u.full_name',
            [$tripId]
        );
        $byExpense = [];
        foreach ($shares as $s) {
            $byExpense[$s['expense_id']][] = $s;
        }
        foreach ($rows as &$r) {
            $r['shares'] = $byExpense[$r['id']] ?? [];
        }
        unset($r);
        return $rows;
    }

    public static function findExpense(int $id): ?array
    {
        return Database::fetch(
            'SELECT e.id, e.trip_id, e.created_by, t.owner_id, t.status
             FROM trip_expenses e JOIN trips t ON t.id = e.trip_id WHERE e.id = ?',
            [$id]
        );
    }

    /**
     * Chia đều $amount cho các người trong $userIds theo đồng; phần lẻ cộng cho người đầu tiên.
     * Trả về [user_id => số tiền].
     */
    public static function splitEqually(int $amount, array $userIds): array
    {
        $userIds = array_values($userIds);
        $count = count($userIds);
        if ($count === 0) {
            return [];
        }
        $base = intdiv($amount, $count);
        $shares = array_fill_keys($userIds, $base);
        $shares[$userIds[0]] += $amount - $base * $count;
        return $shares;
    }

    /**
     * Ghi khoản chi và phần chịu của từng người trong một transaction.
     * $paidBy = null nghĩa là trả từ quỹ chung. Trả về false nếu chuyến đã chốt.
     */
    public static function addExpense(int $tripId, ?int $paidBy, int $amount, string $note, string $date, int $createdBy, array $shareUserIds): bool
    {
        return Database::transaction(function () use ($tripId, $paidBy, $amount, $note, $date, $createdBy, $shareUserIds) {
            if (!self::lockOpen($tripId)) {
                return false;
            }
            $expenseId = Database::insert(
                'INSERT INTO trip_expenses (trip_id, paid_by, amount, note, spent_date, created_by) VALUES (?, ?, ?, ?, ?, ?)',
                [$tripId, $paidBy, $amount, trim($note), $date, $createdBy]
            );
            foreach (self::splitEqually($amount, $shareUserIds) as $userId => $share) {
                Database::insert(
                    'INSERT INTO trip_expense_shares (expense_id, user_id, amount) VALUES (?, ?, ?)',
                    [$expenseId, $userId, $share]
                );
            }
            return true;
        });
    }

    public static function deleteExpense(int $id): void
    {
        Database::query('DELETE FROM trip_expenses WHERE id = ?', [$id]);
    }

    // ---- Trả tiền lại ----

    /** Các lần trả tiền lại của chuyến, mới nhất trước, kèm tên người trả và người nhận */
    public static function repayments(int $tripId): array
    {
        return Database::fetchAll(
            'SELECT r.id, r.from_user, r.to_user, r.amount, r.note, r.status, r.created_by, r.created_at, r.confirmed_at,
                    f.full_name AS from_name, t.full_name AS to_name
             FROM trip_repayments r
             JOIN users f ON f.id = r.from_user
             JOIN users t ON t.id = r.to_user
             WHERE r.trip_id = ? ORDER BY r.created_at DESC, r.id DESC',
            [$tripId]
        );
    }

    public static function findRepayment(int $id): ?array
    {
        return Database::fetch(
            'SELECT id, trip_id, from_user, to_user, amount, status, created_by FROM trip_repayments WHERE id = ?',
            [$id]
        );
    }

    /**
     * Ghi một lần trả tiền lại. $confirmed = true khi chính người nhận ghi ("Đã nhận"),
     * false khi người trả ghi ("Tôi đã trả"), phải chờ người nhận xác nhận. Trả về id dòng mới.
     */
    public static function addRepayment(int $tripId, int $fromUser, int $toUser, int $amount, ?string $note, int $createdBy, bool $confirmed): int
    {
        $note = $note !== null ? trim($note) : '';
        return Database::insert(
            'INSERT INTO trip_repayments (trip_id, from_user, to_user, amount, note, status, created_by, confirmed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ' . ($confirmed ? 'NOW()' : 'NULL') . ')',
            [$tripId, $fromUser, $toUser, $amount, $note !== '' ? $note : null, $confirmed ? 'confirmed' : 'pending', $createdBy]
        );
    }

    /** Người nhận xác nhận đã nhận tiền. Trả về false nếu không phải người nhận hoặc đã xác nhận rồi */
    public static function confirmRepayment(int $id, int $userId): bool
    {
        return Database::query(
            "UPDATE trip_repayments SET status = 'confirmed', confirmed_at = NOW()
             WHERE id = ? AND to_user = ? AND status = 'pending'",
            [$id, $userId]
        )->rowCount() > 0;
    }

    public static function deleteRepayment(int $id): void
    {
        Database::query('DELETE FROM trip_repayments WHERE id = ?', [$id]);
    }

    /** Các khoản người khác báo đã trả cho người này, đang chờ người này xác nhận (hiện ở Thông báo) */
    public static function pendingRepaymentsFor(int $userId): array
    {
        return Database::fetchAll(
            "SELECT r.id, r.trip_id, r.amount, r.note, r.created_at, f.full_name AS from_name, t.name AS trip_name
             FROM trip_repayments r
             JOIN users f ON f.id = r.from_user
             JOIN trips t ON t.id = r.trip_id
             WHERE r.to_user = ? AND r.status = 'pending'
             ORDER BY r.created_at DESC, r.id DESC",
            [$userId]
        );
    }

    public static function countPendingRepayments(int $userId): int
    {
        return (int)Database::fetch(
            "SELECT COUNT(*) AS n FROM trip_repayments WHERE to_user = ? AND status = 'pending'",
            [$userId]
        )['n'];
    }

    // ---- Tổng kết và chia tiền ----

    /**
     * Tính tổng kết cho một chuyến.
     * $members: kết quả members(), $contributions: contributions(), $expenses: expenses(), $repayments: repayments().
     * Trả về:
     *   rows              [user_id => name, contributed, paid, owed, repaid, received, balance] cho thành viên đã tham gia
     *                     (repaid/received: tổng đã trả lại / đã nhận lại, chỉ tính khoản đã xác nhận)
     *   totalContributed, fundSpent, fundRemaining (có thể âm: quỹ chi quá số đã góp), totalExpense
     *   transfers         [from, to, amount, pending] gợi ý ai còn phải đưa ai bao nhiêu;
     *                     pending = số tiền người trả đã báo trả cho đúng người đó nhưng người nhận chưa xác nhận
     */
    public static function summary(array $trip, array $members, array $contributions, array $expenses, array $repayments = []): array
    {
        $rows = [];
        foreach ($members as $m) {
            if ($m['status'] === 'joined') {
                $rows[(int)$m['user_id']] = [
                    'user_id' => (int)$m['user_id'], 'name' => $m['full_name'], 'is_owner' => (bool)$m['is_owner'],
                    'contributed' => 0, 'paid' => 0, 'owed' => 0, 'repaid' => 0, 'received' => 0, 'balance' => 0,
                ];
            }
        }

        $pendingPairs = [];
        foreach ($repayments as $p) {
            $from = (int)$p['from_user'];
            $to = (int)$p['to_user'];
            if ($p['status'] !== 'confirmed') {
                $pendingPairs[$from . '-' . $to] = ($pendingPairs[$from . '-' . $to] ?? 0) + (int)$p['amount'];
                continue;
            }
            if (isset($rows[$from])) {
                $rows[$from]['repaid'] += (int)$p['amount'];
            }
            if (isset($rows[$to])) {
                $rows[$to]['received'] += (int)$p['amount'];
            }
        }

        $totalContributed = 0;
        foreach ($contributions as $c) {
            $totalContributed += (int)$c['amount'];
            if (isset($rows[(int)$c['user_id']])) {
                $rows[(int)$c['user_id']]['contributed'] += (int)$c['amount'];
            }
        }

        $fundSpent = 0;
        $totalExpense = 0;
        foreach ($expenses as $e) {
            $totalExpense += (int)$e['amount'];
            if ($e['paid_by'] === null) {
                $fundSpent += (int)$e['amount'];
            } elseif (isset($rows[(int)$e['paid_by']])) {
                $rows[(int)$e['paid_by']]['paid'] += (int)$e['amount'];
            }
            foreach ($e['shares'] as $s) {
                if (isset($rows[(int)$s['user_id']])) {
                    $rows[(int)$s['user_id']]['owed'] += (int)$s['amount'];
                }
            }
        }

        $fundRemaining = $totalContributed - $fundSpent;
        foreach ($rows as $userId => &$r) {
            $r['balance'] = $r['contributed'] + $r['paid'] - $r['owed'] + $r['repaid'] - $r['received'];
            if ($userId === (int)$trip['owner_id']) {
                $r['balance'] -= $fundRemaining; // quỹ dư đang nằm ở trưởng đoàn
            }
        }
        unset($r);

        $transfers = self::suggestTransfers(array_map(fn ($r) => $r['balance'], $rows));
        foreach ($transfers as &$t) {
            $t['pending'] = $pendingPairs[$t['from'] . '-' . $t['to']] ?? 0;
        }
        unset($t);

        return [
            'rows'             => $rows,
            'totalContributed' => $totalContributed,
            'fundSpent'        => $fundSpent,
            'fundRemaining'    => $fundRemaining,
            'totalExpense'     => $totalExpense,
            'transfers'        => $transfers,
        ];
    }

    /**
     * Gợi ý ai đưa ai bao nhiêu bằng thuật toán tham lam: người nợ nhiều nhất trả cho
     * người được nhận nhiều nhất, lặp đến khi hết. $balances: [user_id => chênh lệch].
     * Trả về danh sách [from, to, amount] (from, to là user_id).
     */
    public static function suggestTransfers(array $balances): array
    {
        $debtors = [];
        $creditors = [];
        foreach ($balances as $userId => $balance) {
            if ($balance < 0) {
                $debtors[$userId] = -$balance;
            } elseif ($balance > 0) {
                $creditors[$userId] = $balance;
            }
        }

        $transfers = [];
        while ($debtors && $creditors) {
            arsort($debtors);
            arsort($creditors);
            $from = array_key_first($debtors);
            $to = array_key_first($creditors);
            $amount = min($debtors[$from], $creditors[$to]);
            $transfers[] = ['from' => (int)$from, 'to' => (int)$to, 'amount' => $amount];
            $debtors[$from] -= $amount;
            $creditors[$to] -= $amount;
            if ($debtors[$from] === 0) {
                unset($debtors[$from]);
            }
            if ($creditors[$to] === 0) {
                unset($creditors[$to]);
            }
        }
        return $transfers;
    }

    // ---- Chốt chuyến ----

    /**
     * Chốt chuyến trong một transaction: mỗi thành viên có phần phải chịu > 0 được ghi một giao dịch chi
     * (danh mục "Du lịch", ví đầu tiên đang dùng, ghi chú "Chuyến đi: <tên>"), rồi đặt trạng thái settled.
     * Trả về số giao dịch đã tạo, hoặc 'settled' (đã chốt rồi), 'no_expense' (chưa có khoản chi nào).
     */
    public static function settle(int $tripId)
    {
        return Database::transaction(function () use ($tripId) {
            $trip = Database::fetch('SELECT id, name, status FROM trips WHERE id = ? FOR UPDATE', [$tripId]);
            if ($trip === null || $trip['status'] !== 'open') {
                return 'settled';
            }
            $hasExpense = Database::fetch('SELECT id FROM trip_expenses WHERE trip_id = ? LIMIT 1', [$tripId]);
            if ($hasExpense === null) {
                return 'no_expense';
            }

            $owed = Database::fetchAll(
                'SELECT s.user_id, SUM(s.amount) AS total
                 FROM trip_expense_shares s JOIN trip_expenses e ON e.id = s.expense_id
                 WHERE e.trip_id = ? GROUP BY s.user_id ORDER BY s.user_id',
                [$tripId]
            );

            $categoryId = self::travelCategoryId();
            $note = mb_substr('Chuyến đi: ' . $trip['name'], 0, 255);
            $count = 0;
            foreach ($owed as $row) {
                $amount = (int)$row['total'];
                if ($amount <= 0) {
                    continue;
                }
                $userId = (int)$row['user_id'];
                $wallets = Wallet::forUser($userId);
                $walletId = $wallets ? (int)$wallets[0]['id'] : Wallet::create($userId, 'Tiền mặt', 'cash', 0);

                $transactionId = Transaction::create($userId, [
                    'wallet_id'   => $walletId,
                    'category_id' => $categoryId,
                    'type'        => 'expense',
                    'amount'      => $amount,
                    'trans_date'  => date('Y-m-d'),
                    'note'        => $note,
                ]);
                Database::query(
                    'UPDATE trip_members SET transaction_id = ? WHERE trip_id = ? AND user_id = ?',
                    [$transactionId, $tripId, $userId]
                );
                $count++;
            }

            Database::query("UPDATE trips SET status = 'settled', settled_at = NOW() WHERE id = ?", [$tripId]);
            return $count;
        });
    }

    /** Id danh mục mặc định "Du lịch"; chưa có (migration chưa chạy đủ) thì tạo luôn */
    private static function travelCategoryId(): int
    {
        $row = Database::fetch(
            "SELECT id FROM categories WHERE user_id IS NULL AND type = 'expense' AND name = 'Du lịch' ORDER BY id LIMIT 1"
        );
        if ($row) {
            return (int)$row['id'];
        }
        return Category::createDefault('Du lịch', 'expense', 'airplane-tilt');
    }
}
