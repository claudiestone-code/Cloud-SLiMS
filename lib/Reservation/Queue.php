<?php
/**
 * @desc Reservation requests that are waiting for the library staff.
 *
 * A student's basket lives only in the session ($_SESSION['m_mark_biblio']); it becomes a
 * request when the student submits it, which writes one row per title to the `reserve` table.
 * That table is what the staff Reservations page lists, so this class counts the same rows.
 * A request waits until the librarian checks the copy out to the member (the loan removes
 * its row) or until it is older than $sysconf['reserve_expire_periode'] days, when the
 * Reservations page shows it as Expired.
 */

namespace SLiMS\Reservation;

use SLiMS\DB;

final class Queue
{
    /** Same rule as the Reservations entry in the staff menu. */
    public static function canView(): bool
    {
        return \utility::havePrivilege('circulation', 'r')
            && ((int)($_SESSION['uid'] ?? 0) === 1 || \utility::haveAccess('circulation.reserve-list'));
    }

    /** Requests made before this moment have expired (same cut-off as the Reservations page). */
    public static function cutoff(): string
    {
        global $sysconf;
        return date('Y-m-d 00:00:00', strtotime('-' . max(0, (int)($sysconf['reserve_expire_periode'] ?? 0)) . ' days'));
    }

    /**
     * @return array{count:int, latest:int} requests waiting now, and the highest request number
     *         ever stored (request numbers only go up, so a bigger one is a newer request)
     */
    public static function summary(): array
    {
        $query = DB::getInstance()->prepare('SELECT COALESCE(SUM(reserve_date >= ?), 0), COALESCE(MAX(reserve_id), 0) FROM reserve');
        $query->execute([self::cutoff()]);
        [$count, $latest] = $query->fetch(\PDO::FETCH_NUM);
        return ['count' => (int)$count, 'latest' => (int)$latest];
    }

    /**
     * One member's reservations, each with what the librarian can do about it (see assess()).
     *
     * @return array<int, array> rows of the reserve table plus title, item/loan details and 'assessment'
     */
    public static function forMember(string $memberId): array
    {
        $query = DB::getInstance()->prepare(
            'SELECT r.reserve_id, r.member_id, r.biblio_id, r.item_code, r.reserve_date, b.title,
                    i.item_code AS found_code, COALESCE(ist.no_loan, 0) AS no_loan,
                    (SELECT COUNT(*) FROM loan AS l WHERE l.item_code = r.item_code AND l.is_lent = 1 AND l.is_return = 0) AS on_loan
             FROM reserve AS r
             LEFT JOIN biblio AS b ON b.biblio_id = r.biblio_id
             LEFT JOIN item AS i ON i.item_code = r.item_code
             LEFT JOIN mst_item_status AS ist ON ist.item_status_id = i.item_status_id
             WHERE r.member_id = ? ORDER BY r.reserve_id'
        );
        $query->execute([$memberId]);
        $rows = $query->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as &$row) $row['assessment'] = self::assess($row);
        return $rows;
    }

    /**
     * Can the copy assigned to this reservation be checked out to its member right now?
     * Loan limits, due dates and "reserved by someone else first" are left to the normal
     * checkout code (circulation::addLoanSession), so they behave exactly as for a scanned barcode.
     *
     * @param array $row a row from forMember()
     * @return array{ok:bool, code:string, reason:string, item_code:string}
     */
    public static function assess(array $row): array
    {
        $item = (string)($row['item_code'] ?? '');
        if ((string)$row['reserve_date'] < self::cutoff()) {
            return ['ok' => false, 'code' => 'expired', 'item_code' => $item, 'reason' => __('This reservation has expired.')];
        }
        if ($item === '' || ($row['found_code'] ?? null) === null) {
            return ['ok' => false, 'code' => 'no_copy', 'item_code' => $item, 'reason' => __('No copy has been assigned to this reservation.')];
        }
        if ((int)($row['no_loan'] ?? 0) > 0) {
            return ['ok' => false, 'code' => 'not_loanable', 'item_code' => $item, 'reason' => __('The assigned copy cannot be loaned (its status does not allow loans).')];
        }
        if ((int)($row['on_loan'] ?? 0) > 0) {
            return ['ok' => false, 'code' => 'on_loan', 'item_code' => $item, 'reason' => __('The assigned copy is still on loan.')];
        }
        return ['ok' => true, 'code' => 'ok', 'item_code' => $item, 'reason' => ''];
    }

    /**
     * Look a reservation up again on the server and check it belongs to the member in the
     * open transaction and can still be fulfilled.
     *
     * @return array{ok:bool, code:string, reason:string, item_code:string}
     */
    public static function fulfilment(int $reserveId, string $memberId): array
    {
        $query = DB::getInstance()->prepare('SELECT member_id FROM reserve WHERE reserve_id = ?');
        $query->execute([$reserveId]);
        $owner = $query->fetchColumn();
        if ($owner === false) {
            return ['ok' => false, 'code' => 'gone', 'item_code' => '', 'reason' => __('This reservation no longer exists. Open the Reserve tab again to refresh it.')];
        }
        if ((string)$owner !== $memberId) {
            return ['ok' => false, 'code' => 'other_member', 'item_code' => '', 'reason' => __('This reservation does not belong to the member in this transaction.')];
        }
        foreach (self::forMember($memberId) as $row) {
            if ((int)$row['reserve_id'] === $reserveId) return $row['assessment'];
        }
        return ['ok' => false, 'code' => 'gone', 'item_code' => '', 'reason' => __('This reservation no longer exists. Open the Reserve tab again to refresh it.')];
    }

    /** Waiting requests that arrived after request number $id. */
    public static function newSince(int $id): int
    {
        $query = DB::getInstance()->prepare('SELECT COUNT(*) FROM reserve WHERE reserve_id > ? AND reserve_date >= ?');
        $query->execute([max(0, $id), self::cutoff()]);
        return (int)$query->fetchColumn();
    }
}
