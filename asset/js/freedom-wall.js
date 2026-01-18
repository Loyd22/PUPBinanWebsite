/**
 * Freedom Wall Feature
 * Allows community members to post short messages with moderation
 */

(function() {
  'use strict';

  // =====================================================
  // Configuration & Constants
  // =====================================================

  const PROFANITY_FILTER = {
    // Comprehensive profanity and inappropriate words to filter
    // Frontend filter for community guidelines; backend moderation also recommended
    words: [
      // Profanity & Vulgar Language (28 words)
      'damn', 'hell', 'crap', 'pissed', 'piss', 'ass', 'bastard', 'bitch', 'dammit',
      'freaking', 'friggin', 'cunt', 'dick', 'bullshit',
      // Tagalog: puke, bayag, arse, putang, pucha, puta, tapos, sira ulo
      'puke', 'bayag', 'putang', 'pucha', 'puta', 'sira ulo', 'putol',
      'kunting', 'leche', 'ampota', 'tite', 'burat',
      
      // Abuse & Harassment (30 words)
      'stupid', 'dumb', 'idiot', 'retard', 'moron', 'loser', 'trash', 'scumbag',
      'pathetic', 'worthless', 'useless', 'asshole', 'jerk',
      // Tagalog: tanga, bobo, inutil, tarantado, gago, ulol, tatanga
      'tanga', 'bobo', 'inutil', 'tarantado', 'gago', 'ulol', 'tatanga', 'bobong',
      'buang', 'kopong', 'tangang',

      // Hate Speech & Discrimination (15 words)
      'racist', 'sexist', 'homophobic', 'transphobic', 'ableist', 'discriminatory',
      'prejudiced', 'bigot', 'hateful',
      // Tagalog: Additional hate speech terms
      'dilawan', 'dutertard', 'bayaran', 'mangmang', 'babayaran',
      
      // Sexual Content (18 words)
      'porn', 'xxx', 'sex', 'cock', 'pussy', 'horny', 'boobs', 'naked',
      // Tagalog: kantutan, tite, pepe, burat, puta (already added), pakantot
      'kantutan', 'tite', 'pepe', 'burat', 'pakantot',
      'putakti', 'kantutan mo', 'titimonyo', 'pepeno',
      
      // Violence & Threats (14 words)
      'kill', 'murder', 'rape', 'hurt', 'attack', 'beat', 'violent',
      // Tagalog: Additional violence terms
      'sampalin', 'bantayan', 'babagahin', 'sakyan', 'pukpukin', 'sirain',
      
      // Spam & Scams (9 words)
      'bitcoin', 'crypto', 'forex', 'mlm', 'click here', 'buy now', 'limited time',
      'free money', 'guaranteed',
      
      // Drug References (12 words)
      'cocaine', 'heroin', 'meth', 'weed', 'pot', 'crack', 'acid', 'molly',
      // Tagalog: Additional drug terms
      'shabu', 'pot', 'alak', 'ligtas',
      
      // Policy Violations (4 words)
      'external link', 'email spam', 'commercial', 'advertisement'
    ],
    
    replacements: {
      // Replace with safe alternatives
      '*censored*': '*censored*'
    }
  };
  
  // =====================================================
  // How to Extend the Profanity Filter
  // =====================================================
  // 
  // To add more words, follow these steps:
  // 1. Identify the word category (Profanity, Abuse, Hate, Sexual, Violence, Spam, Drugs, Policy)
  // 2. Find the appropriate section above (marked with category comment)
  // 3. Add your word to that section's array in lowercase
  // 4. Example: if adding "newbadword" to Profanity section:
  //    'damn', 'hell', 'crap', ..., 'newbadword',
  // 5. Test by submitting a Freedom Wall post with the word
  // 6. The form validation will prevent submission and show warning
  //
  // IMPORTANT: Keep all words in lowercase for case-insensitive matching
  // IMPORTANT: This is a frontend filter; always implement backend moderation too
  // IMPORTANT: Users can bypass this - never rely on it alone for security

  const CONFIG = {
    maxMessageLength: 250,
    storageKey: 'freedomWallPosts',
    maxPosts: 50, // Keep most recent N posts
  };

  // =====================================================
  // Utilities
  // =====================================================

  /**
   * Check if text contains inappropriate content
   * @param {string} text - Text to check
   * @returns {boolean} - True if inappropriate content found
   */
  function hasInappropriateContent(text) {
    const lowerText = text.toLowerCase();
    return PROFANITY_FILTER.words.some(word => {
      // Use word boundaries to match whole words only
      // This prevents 'hello' from matching 'hell'
      const regex = new RegExp('\\b' + word.toLowerCase() + '\\b');
      return regex.test(lowerText);
    });
  }

  /**
   * Sanitize text by escaping HTML entities
   * @param {string} text - Text to sanitize
   * @returns {string} - Sanitized text
   */
  function sanitizeText(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  /**
   * Format timestamp to relative time (e.g., "5 minutes ago")
   * @param {Date|number} date - Date object or timestamp
   * @returns {string} - Formatted relative time
   */
  function formatRelativeTime(date) {
    const now = new Date();
    const timestamp = date instanceof Date ? date : new Date(date);
    const seconds = Math.floor((now - timestamp) / 1000);

    if (seconds < 60) return 'Just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
    
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours} hour${hours > 1 ? 's' : ''} ago`;
    
    const days = Math.floor(hours / 24);
    if (days < 7) return `${days} day${days > 1 ? 's' : ''} ago`;
    
    const weeks = Math.floor(days / 7);
    if (weeks < 4) return `${weeks} week${weeks > 1 ? 's' : ''} ago`;
    
    return timestamp.toLocaleDateString();
  }

  /**
   * Get all stored posts from localStorage
   * @returns {Array} - Array of post objects
   */
  function getStoredPosts() {
    try {
      const stored = localStorage.getItem(CONFIG.storageKey);
      return stored ? JSON.parse(stored) : [];
    } catch (e) {
      console.error('Error reading posts from storage:', e);
      return [];
    }
  }

  /**
   * Save posts to localStorage
   * @param {Array} posts - Array of post objects
   */
  function savePostsToStorage(posts) {
    try {
      // Keep only the most recent posts
      const trimmedPosts = posts.slice(0, CONFIG.maxPosts);
      localStorage.setItem(CONFIG.storageKey, JSON.stringify(trimmedPosts));
    } catch (e) {
      console.error('Error saving posts to storage:', e);
    }
  }

  /**
   * Create a new post object
   * @param {string} message - Post message
   * @returns {Object} - Post object
   */
  function createPost(message) {
    return {
      id: Date.now(),
      message: sanitizeText(message),
      timestamp: new Date().toISOString(),
      verified: false // For future backend integration
    };
  }

  /**
   * Create HTML for a single post
   * @param {Object} post - Post object
   * @returns {HTMLElement} - Post element
   */
  function createPostElement(post) {
    const postDiv = document.createElement('div');
    postDiv.className = 'freedom-wall-post';
    postDiv.setAttribute('role', 'article');
    
    const relativeTime = formatRelativeTime(new Date(post.timestamp));
    
    postDiv.innerHTML = `
      <p class="post-message">${post.message}</p>
      <div class="post-timestamp" title="${new Date(post.timestamp).toLocaleString()}">
        ${relativeTime}
      </div>
    `;
    
    return postDiv;
  }

  /**
   * Update the posts display by fetching from the database API
   */
  function updatePostsDisplay() {
    const postsContainer = document.getElementById('freedomWallPosts');
    if (!postsContainer) return;

    // Fetch approved posts from the database
    fetch('../api/get-freedom-wall-posts.php')
      .then(response => response.json())
      .then(data => {
        if (data.success && data.posts.length > 0) {
          // Clear container and add posts from database
          postsContainer.innerHTML = '';
          data.posts.forEach(post => {
            // Convert API post format to match our post format
            const postElement = createPostElement({
              message: post.message,
              timestamp: post.posted_at
            });
            postsContainer.appendChild(postElement);
          });
        } else {
          // No approved posts
          postsContainer.innerHTML = `
            <div class="empty-state">
              <p>No posts yet. Be the first to share your thoughts!</p>
            </div>
          `;
        }
      })
      .catch(error => {
        console.error('Error fetching posts:', error);
        // Fallback to localStorage
        const posts = getStoredPosts();
        
        if (posts.length === 0) {
          postsContainer.innerHTML = `
            <div class="empty-state">
              <p>No posts yet. Be the first to share your thoughts!</p>
            </div>
          `;
          return;
        }

        // Clear container and add posts from localStorage
        postsContainer.innerHTML = '';
        posts.forEach(post => {
          const postElement = createPostElement(post);
          postsContainer.appendChild(postElement);
        });
      });
  }

  // =====================================================
  // Modal Management
  // =====================================================

  function initializeModalHandlers() {
    const modal = document.getElementById('guidelinesModal');
    const openBtn = document.getElementById('openGuidelinesModal');
    const closeBtn = document.getElementById('closeGuidelinesModal');
    const acceptBtn = document.getElementById('acceptGuidelinesBtn');
    const checkbox = document.getElementById('acceptGuidelines');

    if (!modal || !openBtn || !closeBtn) return;

    /**
     * Open guidelines modal
     */
    function openModal() {
      modal.classList.add('is-open');
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('modal-open');
      closeBtn.focus();
    }

    /**
     * Close guidelines modal
     */
    function closeModal() {
      modal.classList.remove('is-open');
      modal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('modal-open');
      // Return focus to the link button
      openBtn.focus();
    }

    // Event listeners
    openBtn.addEventListener('click', (e) => {
      e.preventDefault();
      openModal();
    });

    closeBtn.addEventListener('click', closeModal);

    if (acceptBtn) {
      acceptBtn.addEventListener('click', closeModal);
    }

    // Close modal when clicking on overlay
    const overlay = modal.querySelector('.modal-overlay');
    if (overlay) {
      overlay.addEventListener('click', closeModal);
    }

    // Close modal with Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && modal.classList.contains('is-open')) {
        closeModal();
      }
    });

    // Auto-check guidelines when modal is accepted
    if (acceptBtn) {
      acceptBtn.addEventListener('click', () => {
        checkbox.checked = true;
      });
    }
  }

  // =====================================================
  // Form Management
  // =====================================================

  function initializeFormHandlers() {
    const form = document.getElementById('freedomWallForm');
    const textarea = document.getElementById('freedomWallMessage');
    const charCount = document.getElementById('charCount');
    const checkbox = document.getElementById('acceptGuidelines');
    const submitBtn = document.querySelector('.freedom-wall-submit');
    const formMessage = document.getElementById('formMessage');

    if (!form || !textarea) return;

    /**
     * Update character counter
     */
    function updateCharCount() {
      const count = textarea.value.length;
      charCount.textContent = count;

      const counter = document.querySelector('.char-counter');
      if (counter) {
        counter.classList.remove('warning', 'limit-reached');
        if (count > 200) {
          counter.classList.add('warning');
        }
        if (count === CONFIG.maxMessageLength) {
          counter.classList.add('limit-reached');
        }
      }
    }

    /**
     * Show form message
     * @param {string} message - Message text
     * @param {string} type - Message type: 'success' or 'error'
     */
    function showMessage(message, type = 'success') {
      if (!formMessage) return;
      
      formMessage.textContent = message;
      formMessage.className = `form-message show ${type}`;

      // Auto-hide message after 4 seconds
      setTimeout(() => {
        formMessage.classList.remove('show');
      }, 4000);
    }

    /**
     * Validate form
     * @returns {Object|null} - Error object or null if valid
     */
    function validateForm() {
      const message = textarea.value.trim();

      if (!message) {
        return { field: 'message', error: 'Please enter a message' };
      }

      if (message.length < 5) {
        return { field: 'message', error: 'Message must be at least 5 characters' };
      }

      if (message.length > CONFIG.maxMessageLength) {
        return { field: 'message', error: `Message exceeds ${CONFIG.maxMessageLength} characters` };
      }

      if (hasInappropriateContent(message)) {
        return { 
          field: 'message', 
          error: 'Your message contains inappropriate content. Please revise and try again.' 
        };
      }

      if (!checkbox.checked) {
        return { 
          field: 'guidelines', 
          error: 'Please accept the Community Guidelines & Privacy Policy' 
        };
      }

      return null;
    }

    /**
     * Handle form submission
     */
    function handleSubmit(e) {
      e.preventDefault();

      // Validate
      const error = validateForm();
      if (error) {
        showMessage(error.error, 'error');
        textarea.classList.add('invalid');
        return;
      }

      textarea.classList.remove('invalid');

      // Disable submit button during submission
      submitBtn.disabled = true;
      submitBtn.textContent = 'Posting...';

      // Get message
      const message = textarea.value.trim();

      // Send to backend API
      const formData = new FormData();
      formData.append('message', message);

      fetch('../api/save-freedom-wall-post.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Create local post object for immediate display
          const post = createPost(message);
          const posts = getStoredPosts();
          posts.unshift(post);
          savePostsToStorage(posts);

          // Update display
          updatePostsDisplay();

          // Reset form
          form.reset();
          updateCharCount();
          checkbox.checked = false;

          // Show success message
          const pendingNote = 'Your post is pending admin approval.';
          const successMsg = data.flagged ? 
            `Your message has been submitted and will be reviewed by moderators. ${pendingNote}` : 
            `Your message has been submitted. ${pendingNote}`;
          showMessage(successMsg, 'success');

          // Scroll to posts section
          const postsSection = document.querySelector('.freedom-wall-posts-wrapper');
          if (postsSection) {
            postsSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
        } else {
          showMessage(data.message || 'Error posting message. Please try again.', 'error');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        showMessage('Network error. Please check your connection and try again.', 'error');
      })
      .finally(() => {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.textContent = 'Post';
      });
    }

    // Event listeners
    textarea.addEventListener('input', updateCharCount);
    form.addEventListener('submit', handleSubmit);

    // Prevent form submission with Enter key (allow only with Ctrl/Cmd+Enter)
    textarea.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.ctrlKey && !e.metaKey) {
        // Allow normal Enter key behavior (new line)
        // Form submission requires Ctrl+Enter or clicking button
      }
    });

    // Initial char count
    updateCharCount();
  }

  // =====================================================
  // Initialization
  // =====================================================

  /**
   * Initialize Freedom Wall feature
   */
  function initialize() {
    // Wait for DOM to be fully loaded
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initialize);
      return;
    }

    // Check if Freedom Wall elements exist on page
    const freedomWall = document.getElementById('freedom-wall');
    if (!freedomWall) return;

    // Initialize components
    initializeModalHandlers();
    initializeFormHandlers();
    updatePostsDisplay();

    console.log('Freedom Wall initialized successfully');
  }

  // Start initialization
  initialize();

})();
