SMART CROP JOURNEY MANAGEMENT SYSTEM - FRONTEND
HTML + CSS only (no JavaScript needed). Works offline.

PUBLIC PAGES
  index.html            Home
  about.html            About
  features.html         Features            (new)
  blog.html             Blog                (new)
  contact.html          Contact             (new)
  farmer_login.html     Farmer Login
  farmer_register.html  Farmer Registration
The navigation bar is: Home | About | Features | Blog | Contact, plus Farmer Login and
Farmer Registration. On phones it becomes a menu button. The header is sticky.
The header and footer are the same on every public page, so if you change a link, change it
in all 7 files.

DASHBOARD PAGES (dashboard/ folder)
Unchanged. The farmer sidebar and all 15 dashboard pages look exactly as before.

IMAGES  (put these in the images/ folder next to the html files)
  crop1.jpg  crop2.jpg  crop3.jpg  crop4.jpg   -> the four home page slider photos
  logo.png                                     -> your logo
If a photo is missing, a green field-row pattern is shown instead. If logo.png is missing,
the placeholder images/logo.svg is used. Nothing breaks. Just add your files and refresh.
Tip: landscape photos around 1600 x 1000 px look best.

FONTS
Bricolage Grotesque (headings) and Figtree (text) are included in the fonts/ folder, with
their licenses (SIL Open Font License). No internet connection is needed.

THINGS TO REPLACE WITH YOUR REAL DETAILS
  - Phone number "+880 1XXX-XXXXXX" and email "support@smartcrop.com"
    (footer on every page, and contact.html)
  - Social media links in the footer (they currently link to "#")
  - Blog posts: blog.html and the "From the blog" section on index.html contain sample
    posts. Replace the titles and text with your own articles.

RUN
Extract ZIP -> open folder in VS Code -> right-click index.html -> Open with Live Server.
You can also double-click index.html.

IMPORTANT
This is frontend only. Login, registration, contact form, recommendation and records use
sample/static data. Later connect PHP + MySQL to make the system real. When you do, add
name="" attributes to the form fields and use method="post" (see the notes inside each form).
