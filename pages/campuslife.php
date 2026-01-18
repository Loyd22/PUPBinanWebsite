<?php
include __DIR__ . '/../DATAANALYTICS/db.php';
require_once __DIR__ . '/../DATAANALYTICS/page_visits.php';
require_once __DIR__ . '/../DATAANALYTICS/page_views.php';
require_once __DIR__ . '/../includes/logo_helper.php';

$page_name = basename(__FILE__, '.php');
$ip = $_SERVER['REMOTE_ADDR'];
$today = date('Y-m-d');   

record_page_visit($conn, $page_name, $ip, $today);

// Log page view for page views analytics
log_page_view($conn, 'campuslife');
$page_views = get_page_visit_count($conn, $page_name);

// Get logo path from settings (same as homepage.php)
$logoPath = get_logo_path($conn);

$total_visitors = 0;
if ($result = $conn->query("SELECT COUNT(*) AS total FROM visitors")) {
  $row = $result->fetch_assoc();
  $total_visitors = (int)($row['total'] ?? 0);
  $result->free();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Campus Life - PUP Bi�an Campus</title>
  <meta name="description" content="Campus life stories, student activities, and community highlights for PUP Bi�an Campus." />
  <meta name="theme-color" content="#7a0019" />
  <link rel="icon" type="image/png" href="../asset/PUPicon.png">
  <link rel="stylesheet" href="../asset/css/site.css" />
  <link rel="stylesheet" href="../asset/css/campuslife.css" />
  <link rel="stylesheet" href="../asset/css/freedom-wall.css" />
  <script defer src="../asset/js/homepage.js"></script>
  <script defer src="../asset/js/traditions-carousel.js"></script>
  <script defer src="../asset/js/mobile-nav.js"></script>
  <script defer src="../asset/js/freedom-wall.js"></script>
</head>

<body>

  <div class="topbar" role="banner">
    <div class="container topbar-inner">
      <div class="seal" aria-hidden="true">
        <a href="../homepage.php">
          <img src="../<?php echo htmlspecialchars($logoPath); ?>" alt="PUP Logo" />
        </a>
      </div>
      <div class="brand" aria-label="Campus name">
        <span class="u">POLYTECHNIC UNIVERSITY OF THE PHILIPPINES</span>
        <span class="c">Biñan Campus</span>
      </div>
    </div>
  </div>

  <header>
    <div class="container nav">
      <div class="brand-nav">
        <div class="seal" aria-hidden="true">
          <a href="../homepage.php">
            <img src="../<?php echo htmlspecialchars($logoPath); ?>" alt="PUP Logo" />
          </a>
        </div>
        <div class="brand" aria-label="Campus name">
          <span class="u">POLYTECHNIC UNIVERSITY OF THE PHILIPPINES</span>
          <span class="c">Biñan Campus</span>
          <nav aria-label="Primary" class="menu" id="menu">
            <a href="../homepage.php">Home</a>
            <a href="./about.php">About</a>
            <a href="./programs.php">Academic Programs</a>
            <a href="./admission_guide.php">Admission</a>
            <a href="./services.php">Student Services</a>
           
            <a class="is-active" href="./campuslife.php">Campus Life</a>
             <a href="./contact.php">Contact Us</a>
                          <a href="https://intelhub.pupbc.site"
   style="
     display:inline-flex;
     align-items:center;
     transition: color 0.2s ease, transform 0.2s ease;
     gap: 5px;

   "
   onmouseover="this.style.color='#FFD700'; this.style.transform='translateY(-2px)'"
   onmouseout="this.style.color='inherit'; this.style.transform='translateY(0)'"
>

    <img 
        src="/images/PUPLogo.png"
        alt="Intelhub Logo"
        style="height:10px; width:auto;transition: transform 0.2s ease;"
    >
    Intelhub
</a>
          </nav>
        </div>
      </div>
      <form class="search-form" action="../search.php" method="get" role="search" aria-label="Site search">
        <input type="text" name="q" placeholder="Search..." aria-label="Search">
        <button type="submit" aria-label="Search">
          <i class="fa-solid fa-magnifying-glass"></i>
        </button>
      </form>
      
      <!-- Mobile Menu Toggle -->
      <button id="mobile-menu-toggle" aria-label="Toggle mobile menu" aria-expanded="false" aria-controls="mobile-nav-panel">
        <span></span>
        <span></span>
        <span></span>
      </button>
    </div>
    
    <!-- Mobile Navigation Panel -->
    <div id="mobile-nav-panel" aria-hidden="true" role="navigation">
      <div class="mobile-nav-header">
        <div class="mobile-nav-logo">
          <img src="../<?php echo htmlspecialchars($logoPath); ?>" alt="PUP Logo" />
          <div class="mobile-nav-brand">
            <span class="u">POLYTECHNIC UNIVERSITY OF THE PHILIPPINES</span>
            <span class="c">Biñan Campus</span>
          </div>
        </div>
      </div>
      <nav class="mobile-nav-menu">
        <!-- Mobile Search Form -->
        <div class="mobile-nav-search">
          <form class="mobile-nav-search-form" action="../search.php" method="get" role="search" aria-label="Site search">
            <input type="text" name="q" placeholder="Search..." aria-label="Search" autocomplete="off">
            <button type="submit" aria-label="Search">
              <i class="fa-solid fa-magnifying-glass"></i>
            </button>
          </form>
        </div>
        <a href="../homepage.php" class="mobile-nav-link">Home</a>
        <a href="./about.php" class="mobile-nav-link">About</a>
        <a href="./programs.php" class="mobile-nav-link">Academic Programs</a>
        <a href="./admission_guide.php" class="mobile-nav-link">Admissions</a>
        <a href="./services.php" class="mobile-nav-link">Student Services</a>
        <a href="./campuslife.php" class="mobile-nav-link is-active">Campus Life</a>
        <a href="./contact.php" class="mobile-nav-link">Contact Us</a>
              <a href="https://intelhub.pupbc.site" class="mobile-nav-link">
    <img 
        src="/images/PUPLogo.png" 
        alt="Intelhub Logo"
        style="height:30px; width:auto; margin-right:8px; margin-left:10px; vertical-align:middle;"
    >
    Intelhub
</a>
      </nav>
    </div>
  </header>

  <main id="content">
    <!-- HERO SECTION -->
    <section class="page-hero">
      <div class="container">
        <div class="page-hero-inner">
          <!-- Left Side: Text Content -->
          <div class="page-hero-text">
            <p class="page-hero-label">STUDENT EXPERIENCE</p>
            <h1 class="page-hero-title">Campus <span class="page-hero-accent">Life</span></h1>
            <p class="page-hero-description">Discover the vibrant student experience at PUP Biñan Campus, from organizations and activities to traditions and community engagement.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="section campus-life-feature">
      <div class="container">
        <article class="card campus-life-card">
          <div class="campus-life-card-content">
            <div class="campus-life-text">
              <h2>Campus Life at PUP Biñan</h2>
              <p>PUP Biñan Campus in Laguna offers a vibrant campus life where being an “Iskolar ng Bayan” is felt not just inside the classroom but in everyday student experiences. Located in the fast-growing City of Biñan, the campus was established through a partnership between PUP and the local government and now operates in a newly constructed four-storey building designed to support modern teaching, learning, and student activities.</p>
              <p>Students are trained in fields such as information technology, business, education, social sciences, and engineering, with a strong focus on transformative education—helping them gain not only technical skills but also values that prepare them to be responsible and service-oriented professionals in the community.</p>
              <p>Surrounded by a clean, organized, and steadily improving campus environment, students experience a close-knit community where faculty, staff, and local government work together to keep education affordable, relevant, and aligned with the PUP mission of being the “Tanglaw ng Bayan” for the youth of Laguna and nearby provinces.</p>
            </div>
            <div class="campus-life-image">
              <img src="../images/campuslifemainphotojpg.jpg" alt="PUP Biñan Campus Life" />
            </div>
          </div>
        </article>
      </div>
    </section>

    <section class="section university-traditions" id="university-traditions">
      <div class="container">
        <h2 class="traditions-main-title">THE UNIVERSITY TRADITIONS</h2>
        
        <?php
        // Function to get images from file system folder (NOT from database)
        // Images are stored INSIDE pupbc-website/images/traditions/ (not outside)
        function get_tradition_images_from_folder(int $traditionId): array {
          // campuslife.php is in pages/, so go up 1 level to pupbc-website/
          // __DIR__ = pupbc-website/pages/
          // dirname(__DIR__) = pupbc-website/
          $baseDir = dirname(__DIR__); // pupbc-website/
          $traditionDir = $baseDir . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'traditions' . DIRECTORY_SEPARATOR . $traditionId;
          
          $images = [];
          if (is_dir($traditionDir)) {
            $files = scandir($traditionDir);
            foreach ($files as $file) {
              if ($file === '.' || $file === '..') continue;
              $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
              if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
                // Path relative to campuslife.php: ../images/traditions/{id}/{file}
                // From pages/ -> ../ = pupbc-website/
                $images[] = '../images/traditions/' . $traditionId . '/' . $file;
              }
            }
            sort($images);
          }
          return $images;
        }
        
        // Fetch traditions from database (ONLY text fields - no images)
        // Order by display_order: lower numbers appear first (top), higher numbers appear later (bottom)
        // NULL values are treated as 999999 so they appear at the bottom
        // Use CAST to ensure numeric sorting
        $traditionsQuery = $conn->query("
          SELECT id, subtitle, title, display_order
          FROM traditions
          WHERE is_active = 1
          ORDER BY COALESCE(CAST(display_order AS UNSIGNED), 999999) ASC, id ASC
        ");
        
        if ($traditionsQuery && $traditionsQuery->num_rows > 0):
          $traditionIndex = 0;
          while ($tradition = $traditionsQuery->fetch_assoc()):
            // Get images directly from file system folder (NOT from database)
            $images = get_tradition_images_from_folder((int)$tradition['id']);
            $traditionSlug = 'tradition-' . $tradition['id'];
            $traditionIndex++;
        ?>
          <div class="tradition-section">
            <h3 class="tradition-subtitle"><?php echo htmlspecialchars($tradition['subtitle'], ENT_QUOTES); ?></h3>
            <div class="tradition-divider"></div>
            <?php if (!empty($images)): ?>
              <div class="tradition-carousel-wrapper">
                <div class="tradition-carousel-track" data-tradition="<?php echo htmlspecialchars($traditionSlug, ENT_QUOTES); ?>">
                  <?php foreach ($images as $image): ?>
                    <div class="tradition-image"
                         data-full="<?php echo htmlspecialchars($image, ENT_QUOTES); ?>"
                         data-alt="<?php echo htmlspecialchars($tradition['subtitle'], ENT_QUOTES); ?>"
                         tabindex="0"
                         role="button"
                         aria-label="Open image in larger view: <?php echo htmlspecialchars($tradition['subtitle'], ENT_QUOTES); ?>">
                      <img src="<?php echo htmlspecialchars($image, ENT_QUOTES); ?>" 
                           alt="<?php echo htmlspecialchars($tradition['subtitle'], ENT_QUOTES); ?>" />
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php else: ?>
              <!-- Show placeholder if no images uploaded yet -->
              <div class="tradition-carousel-wrapper">
                <div class="tradition-carousel-track" data-tradition="<?php echo htmlspecialchars($traditionSlug, ENT_QUOTES); ?>">
                  <div class="tradition-image" style="display: flex; align-items: center; justify-content: center; background: #f3f4f6; color: #6b7280; min-height: 200px;">
                    <div style="text-align: center; padding: 2rem;">
                      <p style="margin: 0; font-size: 0.875rem;">No images uploaded yet</p>
                      <p style="margin: 0.5rem 0 0 0; font-size: 0.75rem; color: #9ca3af;">Upload images via admin panel</p>
                    </div>
                  </div>
                </div>
              </div>
            <?php endif; ?>
            <h4 class="tradition-title"><?php echo htmlspecialchars($tradition['title'], ENT_QUOTES); ?></h4>
          </div>
        <?php
          endwhile;
          $traditionsQuery->free();
        else:
        ?>
          <!-- Fallback content if no traditions in database -->
          <div class="tradition-section">
            <h3 class="tradition-subtitle">Freshmen Orientation</h3>
            <div class="tradition-divider"></div>
            <div class="tradition-carousel-wrapper">
              <div class="tradition-carousel-track" data-tradition="orientation">
                <div class="tradition-image"
                     data-full="../images/event.jpg"
                     data-alt="Freshmen Orientation Event"
                     tabindex="0"
                     role="button"
                     aria-label="Open image in larger view: Freshmen Orientation Event">
                  <img src="../images/event.jpg" alt="Freshmen Orientation Event" />
                </div>
                <div class="tradition-image"
                     data-full="../images/campuslifemainphotojpg.jpg"
                     data-alt="Student Welcome"
                     tabindex="0"
                     role="button"
                     aria-label="Open image in larger view: Student Welcome">
                  <img src="../images/campuslifemainphotojpg.jpg" alt="Student Welcome" />
                </div>
                <div class="tradition-image"
                     data-full="../images/organizationjpg.jpg"
                     data-alt="Orientation Activities"
                     tabindex="0"
                     role="button"
                     aria-label="Open image in larger view: Orientation Activities">
                  <img src="../images/organizationjpg.jpg" alt="Orientation Activities" />
                </div>
              </div>
            </div>
            <h4 class="tradition-title">The Iskolar ng Bayan Welcome</h4>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <div class="tradition-lightbox" id="traditionLightbox" aria-hidden="true">
      <button type="button" class="tradition-lightbox-close" id="traditionLightboxClose" aria-label="Close image preview">&times;</button>
      <img src="" alt="" id="traditionLightboxImage">
    </div>

    <!-- FREEDOM WALL SECTION -->
    <section class="section freedom-wall" id="freedom-wall">
      <div class="container">
        <h2 class="freedom-wall-title">Freedom Wall</h2>
        <p class="freedom-wall-subtitle">Share your thoughts, celebrate achievements, or encourage your fellow Iskolar ng Bayan in a safe and respectful community space.</p>

        <div class="freedom-wall-container">
          <!-- Freedom Wall Form -->
          <div class="freedom-wall-form-wrapper">
            <form id="freedomWallForm" class="freedom-wall-form" novalidate>
              <div class="form-group">
                <label for="freedomWallMessage">Share Your Message</label>
                <textarea 
                  id="freedomWallMessage" 
                  name="message" 
                  class="freedom-wall-textarea"
                  placeholder="Express yourself... (max 250 characters)"
                  maxlength="250"
                  required
                  aria-describedby="charCount"
                ></textarea>
                <div class="char-counter">
                  <span id="charCount">0</span> / 250 characters
                </div>
              </div>

              <div class="form-group checkbox-group">
                <input 
                  type="checkbox" 
                  id="acceptGuidelines" 
                  name="acceptGuidelines" 
                  required
                  aria-describedby="guidelinesDescription"
                >
                <label for="acceptGuidelines" class="checkbox-label">
                  I agree to the 
                  <button 
                    type="button" 
                    id="openGuidelinesModal" 
                    class="link-button"
                    aria-label="Open community guidelines and privacy policy"
                  >
                    Community Guidelines & Privacy Policy
                  </button>
                </label>
                <div id="guidelinesDescription" class="help-text">
                  Please review our guidelines before posting
                </div>
              </div>

              <div class="form-actions">
                <button 
                  type="submit" 
                  class="btn primary freedom-wall-submit"
                  aria-label="Submit your message to the Freedom Wall"
                >
                  Post to Wall
                </button>
              </div>

              <div id="formMessage" class="form-message" role="status" aria-live="polite"></div>
            </form>
          </div>

          <!-- Freedom Wall Posts Display -->
          <div class="freedom-wall-posts-wrapper">
            <h3 class="posts-heading">Recent Posts</h3>
            <div id="freedomWallPosts" class="freedom-wall-posts">
              <div class="empty-state">
                <p>No posts yet. Be the first to share your thoughts!</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Guidelines Modal -->
    <div class="guidelines-modal" id="guidelinesModal" role="dialog" aria-labelledby="guidelinesTitle" aria-hidden="true">
      <div class="modal-overlay"></div>
      <div class="modal-content">
        <div class="modal-header">
          <h2 id="guidelinesTitle">Community Guidelines & Privacy Policy</h2>
          <button 
            type="button" 
            class="modal-close" 
            id="closeGuidelinesModal"
            aria-label="Close guidelines modal"
          >
            &times;
          </button>
        </div>
        <div class="modal-body">
          <div class="guidelines-section">
            <h3>What is the Freedom Wall?</h3>
            <p>The Freedom Wall is a community message board where PUP Biñan students, faculty, and staff can:</p>
            <ul>
              <li><strong>✓</strong> Share thoughts, ideas, and constructive feedback</li>
              <li><strong>✓</strong> Celebrate campus achievements and milestones</li>
              <li><strong>✓</strong> Express appreciation for community members</li>
              <li><strong>✓</strong> Support and encourage fellow Diliman community members</li>
            </ul>
          </div>

          <div class="guidelines-section">
            <h3>Community Guidelines</h3>
            <p><strong>What You CAN Post:</strong></p>
            <ul>
              <li><strong>✓</strong> Motivational messages and encouragement</li>
              <li><strong>✓</strong> Constructive feedback on university matters</li>
              <li><strong>✓</strong> Appreciation posts for classmates, professors, or staff</li>
              <li><strong>✓</strong> Campus events announcements (within 250 characters)</li>
              <li><strong>✓</strong> Campus life stories and experiences</li>
              <li><strong>✓</strong> Genuine questions about student services</li>
            </ul>
            <p><strong>What You CANNOT Post:</strong></p>
            <ul>
              <li><strong>✗</strong> Harassment, bullying, or threats toward any individual</li>
              <li><strong>✗</strong> Hate speech, discrimination, or derogatory language (racism, sexism, homophobia, transphobia, ableism)</li>
              <li><strong>✗</strong> Profanity, obscene language, or sexually explicit content</li>
              <li><strong>✗</strong> Graphic violence or violent threats</li>
              <li><strong>✗</strong> Commercial promotion, spam, or MLM solicitation</li>
              <li><strong>✗</strong> Personal information about others without consent (email, phone, addresses)</li>
              <li><strong>✗</strong> External links or suspicious URLs</li>
              <li><strong>✗</strong> Content violating PUP Code of Conduct or University policies</li>
            </ul>
          </div>

          <div class="guidelines-section">
            <h3>How Moderation Works</h3>
            <p>Your community safety is our priority:</p>
            <ul>
              <li><strong>Automatic Filtering:</strong> Our system automatically detects profanity, hate speech, and inappropriate content. Flagged posts won't be published.</li>
              <li><strong>Human Review:</strong> Campus administrators periodically review posts and may delete content that violates guidelines.</li>
              <li><strong>Anonymous Reporting:</strong> Community members can report concerning posts, and admins will investigate.</li>
              <li><strong>Transparent Actions:</strong> If your post is removed, it's because it violated community standards.</li>
              <li><strong>Appeals:</strong> Contact the Student Affairs office if you believe a removal was unjust.</li>
            </ul>
          </div>

          <div class="guidelines-section">
            <h3>Privacy & Security</h3>
            <p>We respect your privacy:</p>
            <ul>
              <li><strong>Anonymous Posts:</strong> Your posts appear without your name, email, or identifying information.</li>
              <li><strong>IP Tracking:</strong> We record IP addresses only for moderation and abuse prevention, not for identification.</li>
              <li><strong>Data Security:</strong> All posts are stored securely and protected against unauthorized access.</li>
              <li><strong>No Third-Party Sharing:</strong> Your data is never shared with external companies or services.</li>
              <li><strong>Auto-Deletion:</strong> Posts automatically disappear from public view after 30 days, but archived data is retained.</li>
              <li><strong>Manual Deletion:</strong> Deleted posts and associated data are purged within 90 days.</li>
              <li><strong>GDPR Compliant:</strong> You have the right to request information about your posts at any time.</li>
            </ul>
          </div>

          <div class="guidelines-section">
            <h3>Posting Requirements</h3>
            <ul>
              <li><strong>Character Limit:</strong> Maximum 250 characters per post (spaces included)</li>
              <li><strong>English Language:</strong> Posts should be in English for community accessibility</li>
              <li><strong>Original Content:</strong> Plagiarism and unauthorized content copying is prohibited</li>
              <li><strong>One Post at a Time:</strong> Submit posts one at a time; rapid spam submissions will be blocked</li>
              <li><strong>Respectful Tone:</strong> Even critical posts should be expressed respectfully</li>
              <li><strong>No Impersonation:</strong> Do not pretend to be university officials or other identifiable persons</li>
            </ul>
          </div>

          <div class="guidelines-section">
            <h3>Post Retention & Auto-Deletion</h3>
            <p><strong>⏰ Auto-Deletion Policy:</strong></p>
            <ul>
              <li><strong>30-Day Retention:</strong> All approved posts remain visible on the Freedom Wall for 30 days from the date posted</li>
              <li><strong>Automatic Removal:</strong> Posts older than 30 days are automatically removed from the public wall</li>
              <li><strong>Archival:</strong> Removed posts are archived in the database for record-keeping and moderation purposes</li>
              <li><strong>Why?:</strong> This policy keeps the Freedom Wall current and relevant, preventing outdated messages from cluttering the community board</li>
              <li><strong>Admin Override:</strong> Moderators can manually delete posts at any time for policy violations</li>
              <li><strong>Plan Ahead:</strong> If your post has important information, save a copy before 30 days pass!</li>
            </ul>
          </div>

          <div class="guidelines-section">
            <h3>Acceptable Use Policy Agreement</h3>
            <p>By checking the "I agree to the Community Guidelines" checkbox and posting on the Freedom Wall, you:</p>
            <ul>
              <li>Affirm that your content is original and doesn't violate anyone's rights</li>
              <li>Accept that inappropriate content will be automatically filtered or manually removed</li>
              <li>Acknowledge that repeat violations may result in posting restrictions</li>
              <li>Consent to the collection and use of your IP address for moderation purposes</li>
              <li>Understand that campus officials may contact you if your post raises safety concerns</li>
              <li>Agree to treat all community members with respect and dignity</li>
            </ul>
          </div>
        </div>
        <div class="modal-footer">
          <button 
            type="button" 
            class="btn primary" 
            id="acceptGuidelinesBtn"
            aria-label="Accept guidelines and close modal"
          >
            I Understand & Accept
          </button>
        </div>
      </div>
    </div>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const traditionItems = document.querySelectorAll('.tradition-image');
      const lightbox = document.getElementById('traditionLightbox');
      const lightboxImg = document.getElementById('traditionLightboxImage');
      const lightboxClose = document.getElementById('traditionLightboxClose');

      function openLightbox(src, altText) {
        if (!lightbox || !lightboxImg || !src) return;
        lightboxImg.src = src;
        lightboxImg.alt = altText || 'Tradition image';
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('no-scroll');
        if (lightboxClose) {
          lightboxClose.focus();
        }
      }

      function closeLightbox() {
        if (!lightbox || !lightboxImg) return;
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        lightboxImg.src = '';
        lightboxImg.alt = '';
        document.body.classList.remove('no-scroll');
      }

      traditionItems.forEach(item => {
        const img = item.querySelector('img');
        const src = img ? img.getAttribute('src') : item.getAttribute('data-full');
        const altText = img ? img.getAttribute('alt') : item.getAttribute('data-alt');

        if (!src) {
          return;
        }

        item.addEventListener('click', () => openLightbox(src, altText));
        item.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openLightbox(src, altText);
          }
        });
      });

      if (lightboxClose) {
        lightboxClose.addEventListener('click', closeLightbox);
      }

      if (lightbox) {
        lightbox.addEventListener('click', (e) => {
          if (e.target === lightbox) {
            closeLightbox();
          }
        });
      }

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && lightbox && lightbox.classList.contains('is-open')) {
          closeLightbox();
        }
      });
    });
  </script>

  <footer id="contact">
    <div class="container foot">
      <div class="footer-brand-block">
        <div class="footer-logo">
          <img src="../<?php echo htmlspecialchars($logoPath); ?>" alt="PUP Logo" />
          <div>
            <p class="campus-name">POLYTECHNIC UNIVERSITY OF THE PHILIPPINES</p>
            <p class="campus-sub">Biñan Campus</p>
          </div>
        </div>
        <p class="footer-tagline">Serving the nation through quality public education.</p>
        <p class="stats">Page Views: <?php echo $page_views ?? 0; ?> &#8226; Total Visitors: <?php echo $total_visitors ?? 0; ?></p>
      </div>
      <div class="footer-links">
        <div class="footer-column">
          <h4>Academics</h4>
          <a href="./programs.php">Academic Programs</a>
          <a href="./admission_guide.php">Admissions</a>
          <a href="./services.php">Student Services</a>
          <a href="./forms.php">Downloadable Forms</a>
        </div>
        <div class="footer-column">
          <h4>Campus</h4>
          <a href="./campuslife.php">Campus Life</a>
          <a href="./announcement.php">Announcements</a>
          <a href="./faq.php">FAQs</a>
          <a href="./contact.php">Contact Us</a>
        </div>
        <div class="footer-column">
          <h4>Resources</h4>
          <a href="../homepage.php#calendar">Academic Calendar</a>
          <a href="./about.php#vision-mission">Mission &amp; Vision</a>
          <a href="./about.php#history">Campus History</a>
          <a href="../privacy-policy.php">Privacy Policy</a>
        </div>
      </div>
    </div>
    <div class="sub container">
      <span>&copy; <span id="year"></span> PUP Biñan Campus. All rights reserved.</span>
    </div>
  </footer>

</body>

</html>
