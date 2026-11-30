GRAND CREST HOTEL MANAGEMENT SYSTEM  (upgraded)
================================================

HOW TO INSTALL (replace your old project)
1. Stop nothing - just keep XAMPP Apache + MySQL running.
2. Rename your old folder  C:\xampp\htdocs\hotel_management_system  to  hotel_management_system_OLD  (backup).
3. Extract this ZIP so that the folder  C:\xampp\htdocs\hotel_management_system  exists again.
4. Open  http://localhost/hotel_management_system/
5. Your existing phpMyAdmin database is used as-is. DO NOT import any SQL.
   (config/database.php is unchanged - if you edited it in your old copy, copy YOUR version over this one.)

DATABASE
- Existing tables, columns, data and users: NOT changed.
- ONE new table, `reviews`, is created AUTOMATICALLY the first time the site needs it
  (CREATE TABLE IF NOT EXISTS - it never drops or alters anything). You do NOT import any SQL.
- Optional: database/reviews_migration.sql creates the same table by hand (phpMyAdmin > SQL > Go).
  Only needed if your MySQL user is not allowed to create tables (XAMPP "root" is allowed).
- The original .sql dump is intentionally NOT included: it starts with DROP DATABASE and would erase your data.
  Keep the copy from your old folder as a backup only.

GUEST REVIEWS (new)
- Customer: after a booking is "Checked-out", open it under My Bookings > View, give 1-5 stars + optional comment (one review per booking).
- Website: reviews show on the room page and on the homepage (short name only, e.g. "Sarah J.").
- Admin: sidebar > Reviews. Filter by rating/visibility, Hide/Show on the website, or Delete.
- To try it: log in as customer "customer" (password Password@123), open a Checked-out booking, and submit a review.

MAJOR IMPROVEMENTS
- New luxury theme (navy + gold), animated hero (slow zoom + floating gold particles), scroll-reveal animations,
  animated counters, sticky glass navbar, back-to-top button, toast notifications, reduced-motion support.
- Homepage: hero, availability search, featured rooms, live stats from the database, experiences, services, CTA.
- Rooms page: sorting, type pills, price/guest filters, date availability, new room cards with pictures + facilities.
- Room page: picture, facility list, 2-month availability calendar, booking widget, similar rooms.
- Login/Register: split-screen design, show/hide password, password strength meter, confirm-password check.
- Customer: "next stay" card, booking progress stepper, payment badge (Paid / Partial / Unpaid), sort, live room preview when booking.
- Admin/Staff: sorting + payment badge on bookings, room thumbnails + sorting on rooms, refreshed sidebar/dashboards.

ROOM PICTURES
Bundled pictures are generated illustrations (assets/img). To use real photos, put files in assets/img/rooms/ named
  room-101.jpg   (one room)   or   suite.jpg / deluxe.jpg / double.jpg / single.jpg / presidential-suite.jpg / family-room.jpg  (a category)
No code or database change needed.

TESTING HONESTY
PHP was NOT available where this upgrade was made, so pages were NOT executed. Done: lexer/bracket checks on all 46 PHP files,
include and link target checks, helper-function checks, SQL column check against your schema, JavaScript syntax + startup test.
Please click through the site once after installing (see TO CHECK below).

TO CHECK AFTER INSTALL: home, rooms (search + sort), room detail, register, login, book a room, customer dashboard,
admin bookings (sort), admin rooms.
