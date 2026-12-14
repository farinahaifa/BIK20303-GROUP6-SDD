SOFIA SEAFOOD - FUNCTIONAL TABLE QR CODES

WHAT WAS UPDATED
- index.php now generates a QR code for a selected table number.
- menu.php reads the table number from the QR URL and keeps it in the PHP session.
- Orders created from the customer menu are saved with the selected table_no and Pending status.
- qr_codes.php generates printable QR codes for Tables 1 to 12.
- qr_config.php lets you set the address that customers' phones can reach.

IMPORTANT: SET YOUR COMPUTER'S LOCAL NETWORK IP
1. Connect the phone and computer to the same Wi-Fi network.
2. On Windows, open Command Prompt and run: ipconfig
3. Find the IPv4 Address for your active Wi-Fi adapter (example: 192.168.1.15).
4. Open qr_config.php and change:
   $SITE_BASE_URL = '';
   to something like:
   $SITE_BASE_URL = 'http://192.168.1.15/restaurant_project';
5. Make sure Apache and MySQL are running in XAMPP.
6. On your computer, open http://localhost/restaurant_project/qr_codes.php
7. On your phone, scan one of the QR codes. The phone should open the menu page for that table.

If Windows Firewall blocks access, allow Apache HTTP Server on your private network.
Do not use localhost in the QR URL for phone scanning: localhost on a phone points to the phone itself.

The QR images are generated using the QRServer online image service, so internet access is required to display them.
The ordering website and database still run on your XAMPP computer.

DATABASE NOTE
The existing project already uses orders.table_no in admin_add_order.php and payment.php.
The updated customer checkout now writes the table number into that same field.
Keep your existing restaurant_db database; no database redesign is required for this change.
