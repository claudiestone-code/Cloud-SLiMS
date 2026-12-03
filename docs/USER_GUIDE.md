# Cloud-SLiMS user guide

Use this guide with the local demonstration setup in the [README](../README.md). The school rollout, scanner validation, and user acceptance are pending. Use synthetic member details for demonstrations.

## Public catalog

1. Open the library homepage and enter a title, author, ISBN, or exact copy barcode.
2. Select a matching title to view its details and availability.
3. If the search returns no match, check the identifier or try the title. The demonstration catalog includes **Linux In a Nutshell** and its copy **B00009**.

## Sign in and sign out

1. Select **Sign in** and enter the staff username and password. A valid staff account opens **Library Administration**. Use a named account for school operation once provisioned.
2. Use the menu to open Bibliography, Membership, Circulation, or System. Available modules depend on account permissions.
3. Select **Log out** when you finish, especially on a shared workstation.

The updated version also has a demo member view. Keep real member sign-in and reservations subject to the school's scope decision. Demo member access does not grant staff permissions.

## Add a book and barcode a copy

1. In **Bibliography**, choose **Add book**, enter the title, and add author, ISBN, category, and other details where available. Select **Save book**.
2. Open the saved record and select **Add physical copy**. Confirm the title, then enter the copy's unique barcode, shelf or location, and other copy details. Select **Save copy**.
3. Check that the copy appears under the correct title. If the system rejects a duplicate, find the existing copy before assigning a different barcode. Use **Item Barcodes Printing** if labels are needed.

## Add and find a member

1. In **Membership**, choose **Add member**. Enter the member ID, name, birth date, membership type, and a duly authorized initial password and confirmation. Review the displayed expiry date before saving.
2. Use **View Member List** to search by the member ID. Confirm the active status before starting a loan.
3. For a borrowing demonstration, use a valid synthetic member with an expiry date in the future. Use a separate synthetic member to demonstrate expired or blocked membership.

## Check out a copy

1. Open **Circulation → Start Transaction**. Scan or enter the member ID and select **Start checkout**.
2. Verify the member shown, then scan or enter the copy barcode. Review the queued item and due date.
3. Select **Finish Transaction** and confirm the action to save the loan. Check the confirmation before starting the next transaction.
4. If a copy is already on loan or a member is ineligible, review the message and leave the item out of the transaction. If a scan fails, enter the verified identifier manually.

The local tests used typed identifiers. Validate the scanner on the school workstation during the school session.

## Return a copy

1. Open **Circulation → Quick Return**.
2. Scan or enter the copy barcode and submit it. Check the result and verify that the active loan closed.
3. Review any overdue fine shown against the approved school policy. If the item is already returned, confirm its loan status before taking further action.

## Export the database

An authorized staff member can open **System → Database Backup**, start a new database backup, and check that the new archive appears in the backup list. Keep exports in restricted storage because they can contain member records. School IT handles separate backup copies, file and configuration coverage, and recovery verification. See the [maintenance handover note](MAINTENANCE_HANDOVER.pdf).

## During an outage

Record lending and returns in the school's approved fallback log if available. Notify the librarian or school IT. After recovery, reconcile those transactions once and check for duplicates before resuming normal operation.
