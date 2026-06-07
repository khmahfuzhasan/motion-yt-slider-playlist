(function ($) {
  'use strict';

  function initMotionYTWidget(scope, force) {
    if (!scope) {
      return;
    }

    var widgets = [];

    if (scope.matches && scope.matches('.motion-yt-widget')) {
      widgets.push(scope);
    }

    if (scope.querySelectorAll) {
      widgets = widgets.concat(
        Array.prototype.slice.call(scope.querySelectorAll('.motion-yt-widget')),
      );
    }

    if (!widgets.length) {
      return;
    }

    widgets.forEach(function (widget) {
      if (widget.dataset.motionYtInitialized === 'yes') {
        if (!force) {
          return;
        }

        if (typeof widget.motionYTCleanup === 'function') {
          widget.motionYTCleanup();
        }

        widget
          .querySelectorAll(
            '[data-motion-yt-launcher-bound], [data-motion-yt-action-bound], [data-motion-yt-fallback-bound]',
          )
          .forEach(function (boundEl) {
            delete boundEl.dataset.motionYtLauncherBound;
            delete boundEl.dataset.motionYtActionBound;
            delete boundEl.dataset.motionYtFallbackBound;
          });

        delete widget.dataset.motionYtInitialized;
      }

      widget.dataset.motionYtInitialized = 'yes';

      var modal = widget.querySelector('.motion-yt-modal');
      var modalPlayer = widget.querySelector('.motion-yt-modal-player');
      var modalClose = widget.querySelector('.motion-yt-modal-close');
      var modalBackdrop = widget.querySelector('.motion-yt-modal-backdrop');
      var playlistLayout = widget.querySelector('.motion-yt-playlist-layout');
      var embedHost =
        playlistLayout &&
        playlistLayout.getAttribute('data-embed-host') ===
          'https://www.youtube-nocookie.com'
          ? 'https://www.youtube-nocookie.com'
          : 'https://www.youtube.com';
      var openVideoIn =
        playlistLayout &&
        ['inline', 'lightbox', 'youtube'].indexOf(
          playlistLayout.getAttribute('data-open-video-in'),
        ) !== -1
          ? playlistLayout.getAttribute('data-open-video-in')
          : 'inline';
      var autoplayNext =
        playlistLayout &&
        playlistLayout.getAttribute('data-autoplay-next') === 'yes';
      var i18n =
        window.motionYTVSP && window.motionYTVSP.strings
          ? window.motionYTVSP.strings
          : {};
      var liveRegion = widget.querySelector('.motion-yt-sr-status');
      var isElementorEditMode =
        window.elementorFrontend &&
        typeof window.elementorFrontend.isEditMode === 'function' &&
        window.elementorFrontend.isEditMode();

      var currentInlinePlayer = null;
      var currentModalPlayer = null;
      var currentYTPlayer = null;
      var currentInlineVideoId = '';
      var lastFocusedElement = null;
      var cleanupCallbacks = [];
      var isCleanedUp = false;

      function isWidgetMounted() {
        return document.documentElement.contains(widget);
      }

      function cleanupWidget() {
        if (isCleanedUp) {
          return;
        }

        isCleanedUp = true;
        cleanupCallbacks.forEach(function (callback) {
          callback();
        });
        cleanupCallbacks = [];
      }

      widget.motionYTCleanup = cleanupWidget;

      function announce(message) {
        if (!liveRegion || !message) {
          return;
        }

        liveRegion.textContent = '';
        window.setTimeout(function () {
          if (isWidgetMounted()) {
            liveRegion.textContent = message;
          }
        }, 10);
      }

      function claimEditorEvent(event) {
        if (!event || !isElementorEditMode) {
          return;
        }

        event.preventDefault();
        event.stopPropagation();
        if (typeof event.stopImmediatePropagation === 'function') {
          event.stopImmediatePropagation();
        }
      }

      function setPlayingItem(videoId, isPlaying) {
        widget
          .querySelectorAll('.motion-yt-playlist-item.is-playing')
          .forEach(function (item) {
            item.classList.remove('is-playing');
          });

        if (!isPlaying || !videoId) {
          return;
        }

        var playingItem = Array.prototype.slice
          .call(widget.querySelectorAll('.motion-yt-playlist-item'))
          .filter(function (item) {
            return item.getAttribute('data-video-id') === videoId;
          })[0];

        if (playingItem) {
          playingItem.classList.add('is-playing');
        }
      }

      function sendYoutubeCommand(iframe, command) {
        if (!iframe || !iframe.contentWindow || !command) {
          return;
        }

        iframe.contentWindow.postMessage(
          JSON.stringify({
            event: 'command',
            func: command,
            args: [],
          }),
          '*',
        );
      }

      function pauseInlinePlayer() {
        if (!currentInlinePlayer) {
          return;
        }

        if (currentYTPlayer && typeof currentYTPlayer.pauseVideo === 'function') {
          currentYTPlayer.pauseVideo();
        } else {
          sendYoutubeCommand(currentInlinePlayer, 'pauseVideo');
        }

        setPlayingItem(currentInlineVideoId, false);
      }

      function playInlinePlayer() {
        if (!currentInlinePlayer) {
          return;
        }

        if (currentYTPlayer && typeof currentYTPlayer.playVideo === 'function') {
          currentYTPlayer.playVideo();
        } else {
          sendYoutubeCommand(currentInlinePlayer, 'playVideo');
        }

        setPlayingItem(currentInlineVideoId, true);
      }

      function stopAllPlayers(restoreFocus) {
        setPlayingItem('', false);

        if (currentInlinePlayer) {
          if (currentYTPlayer && typeof currentYTPlayer.destroy === 'function') {
            currentYTPlayer.destroy();
            currentYTPlayer = null;
          }
          currentInlinePlayer.remove();
          currentInlinePlayer = null;
          currentInlineVideoId = '';
        }

        if (currentModalPlayer) {
          currentModalPlayer.remove();
          currentModalPlayer = null;
        }

        if (modal && modalPlayer) {
          modalPlayer.innerHTML = '';
          modal.classList.remove('is-open');
          modal.setAttribute('aria-hidden', 'true');
        }

        if (
          restoreFocus &&
          lastFocusedElement &&
          typeof lastFocusedElement.focus === 'function'
        ) {
          lastFocusedElement.focus();
          lastFocusedElement = null;
        }

        var stages = widget.querySelectorAll('.motion-yt-main-player-stage');
        stages.forEach(function (stage) {
          var originalThumb = stage.querySelector(
            '.motion-yt-main-player-thumb',
          );
          if (!originalThumb && stage.dataset.thumbHtml) {
            stage.innerHTML = stage.dataset.thumbHtml;
          }
        });
      }

      function createIframe(videoId) {
        var iframe = document.createElement('iframe');
        var params =
          'autoplay=1&rel=0&enablejsapi=1&origin=' +
          encodeURIComponent(window.location.origin);

        iframe.src =
          embedHost +
          '/embed/' +
          encodeURIComponent(videoId) +
          '?' +
          params;
        if (!isElementorEditMode) {
          iframe.allow =
            'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        }
        iframe.allowFullscreen = true;
        iframe.loading = 'lazy';
        iframe.setAttribute('frameborder', '0');
        iframe.title = i18n.videoPlayer || 'Video player';
        return iframe;
      }

      function loadYoutubeIframeApi() {
        if (window.YT && window.YT.Player) {
          return Promise.resolve(window.YT);
        }

        if (window.motionYTYoutubeApiPromise) {
          return window.motionYTYoutubeApiPromise;
        }

        window.motionYTYoutubeApiPromise = new Promise(function (resolve) {
          var previousCallback = window.onYouTubeIframeAPIReady;
          window.onYouTubeIframeAPIReady = function () {
            if (typeof previousCallback === 'function') {
              previousCallback();
            }
            resolve(window.YT);
          };

          var tag = document.createElement('script');
          tag.src = 'https://www.youtube.com/iframe_api';
          document.head.appendChild(tag);
        });

        return window.motionYTYoutubeApiPromise;
      }

      function playNextPlaylistItem(videoId) {
        var items = Array.prototype.slice.call(
          widget.querySelectorAll('.motion-yt-playlist-item'),
        );
        var visibleItems = items.filter(function (item) {
          return item.style.display !== 'none';
        });
        var currentItem = visibleItems.filter(function (item) {
          return item.getAttribute('data-video-id') === videoId;
        })[0];
        var currentIndex = visibleItems.indexOf(currentItem);
        var nextItem = visibleItems[currentIndex + 1];

        if (
          nextItem &&
          typeof widget.motionYTActivatePlaylistItem === 'function'
        ) {
          widget.motionYTActivatePlaylistItem(nextItem);
          if (typeof widget.motionYTUpdatePlaylistSlider === 'function') {
            widget.motionYTUpdatePlaylistSlider();
          }
        }
      }

      function bindIframeStateHandler(iframe, videoId) {
        if (!iframe || !videoId) {
          return;
        }

        loadYoutubeIframeApi().then(function (YT) {
          if (!isWidgetMounted() || !YT || !YT.Player) {
            return;
          }

          currentYTPlayer = new YT.Player(iframe, {
            events: {
              onStateChange: function (event) {
                if (event.data === YT.PlayerState.PLAYING) {
                  currentInlineVideoId = videoId;
                  setPlayingItem(videoId, true);
                  return;
                }

                if (event.data === YT.PlayerState.PAUSED) {
                  setPlayingItem(videoId, false);
                  return;
                }

                if (event.data === YT.PlayerState.ENDED) {
                  setPlayingItem(videoId, false);
                  if (autoplayNext) {
                    playNextPlaylistItem(videoId);
                  }
                }
              },
            },
          });
        });
      }

      function getFallbackThumbnail() {
        var fallbackText = (
          i18n.thumbnailUnavailable || 'Video thumbnail unavailable'
        )
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;');

        return (
          'data:image/svg+xml;charset=UTF-8,' +
          encodeURIComponent(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 360"><rect width="640" height="360" fill="#1a1a1a"/><circle cx="320" cy="180" r="46" fill="#ff0000"/><path d="M307 154v52l45-26z" fill="#fff"/><text x="320" y="270" fill="#9ca3af" font-family="Arial, sans-serif" font-size="24" text-anchor="middle">' +
              fallbackText +
              '</text></svg>',
          )
        );
      }

      function openExternal(url) {
        var externalWindow = window.open(url, '_blank', 'noopener,noreferrer');
        if (externalWindow) {
          externalWindow.opener = null;
        }
      }

      function getWatchUrl(videoId) {
        return 'https://www.youtube.com/watch?v=' + encodeURIComponent(videoId);
      }

      function createMainThumb(videoId, title, thumb, duration) {
        var launcher = document.createElement('div');
        launcher.className = 'motion-yt-main-player-thumb motion-yt-video-launcher';
        launcher.setAttribute('role', 'button');
        launcher.tabIndex = 0;
        launcher.setAttribute('data-video-id', videoId);
        launcher.setAttribute('data-player-context', 'inline');
        launcher.setAttribute(
          'aria-label',
          (i18n.playVideo || 'Play video') + ': ' + title,
        );

        var image = document.createElement('img');
        image.src = thumb || getFallbackThumbnail();
        image.alt = title;
        image.loading = 'lazy';
        image.decoding = 'async';
        launcher.appendChild(image);

        var playIcon = document.createElement('span');
        playIcon.className = 'motion-yt-play-icon';
        playIcon.innerHTML = '&#9658;';
        launcher.appendChild(playIcon);

        if (duration) {
          var durationEl = document.createElement('span');
          durationEl.className = 'motion-yt-duration';
          durationEl.textContent = duration;
          launcher.appendChild(durationEl);
        }

        return launcher;
      }

      function bindThumbnailFallbacks(root) {
        var thumbnailRoot = root || widget;
        var images = thumbnailRoot.querySelectorAll(
          '.motion-yt-main-player-thumb img, .motion-yt-playlist-thumb img',
        );

        images.forEach(function (image) {
          if (image.dataset.motionYtFallbackBound === 'yes') {
            return;
          }

          image.dataset.motionYtFallbackBound = 'yes';
          image.addEventListener('error', function () {
            if (image.dataset.motionYtFallbackApplied === 'yes') {
              return;
            }

            image.dataset.motionYtFallbackApplied = 'yes';
            image.src = getFallbackThumbnail();
          });
        });
      }

      function setButtonLabel(button, text) {
        if (!button) {
          return;
        }

        var label = button.querySelector('.motion-yt-action-label');
        if (label) {
          label.textContent = text;
          return;
        }

        button.textContent = text;
      }

      function formatCompactCount(value) {
        var count = parseInt(value, 10);

        if (!isFinite(count) || count < 0) {
          return '';
        }

        if (count >= 1000000000) {
          return (count / 1000000000).toFixed(count >= 10000000000 ? 0 : 1).replace(/\.0$/, '') + 'B';
        }

        if (count >= 1000000) {
          return (count / 1000000).toFixed(count >= 10000000 ? 0 : 1).replace(/\.0$/, '') + 'M';
        }

        if (count >= 1000) {
          return (count / 1000).toFixed(count >= 10000 ? 0 : 1).replace(/\.0$/, '') + 'K';
        }

        return String(count);
      }

      function setButtonCount(button, value) {
        if (!button) {
          return;
        }

        var countEl = button.querySelector('.motion-yt-action-count');
        var countText = formatCompactCount(value);

        button.setAttribute('data-like-count', value || '');

        if (button.getAttribute('data-show-like-count') !== 'yes' || !countText || parseInt(value, 10) <= 0) {
          if (countEl) {
            countEl.remove();
          }
          return;
        }

        if (!countEl) {
          countEl = document.createElement('span');
          countEl.className = 'motion-yt-action-count';
          button.appendChild(countEl);
        }

        countEl.textContent = countText;
      }

      function copyText(text, callback) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(callback).catch(function () {
            callback();
          });
          return;
        }

        var input = document.createElement('textarea');
        input.value = text;
        input.setAttribute('readonly', 'readonly');
        input.style.position = 'fixed';
        input.style.opacity = '0';
        document.body.appendChild(input);
        input.select();

        try {
          document.execCommand('copy');
        } catch (error) {}

        document.body.removeChild(input);
        callback();
      }

      function getShareDialog() {
        var dialog = widget.querySelector('.motion-yt-share-modal');

        if (dialog) {
          return dialog;
        }

        dialog = document.createElement('div');
        dialog.className = 'motion-yt-share-modal';
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-hidden', 'true');
        dialog.innerHTML =
          '<div class="motion-yt-share-backdrop"></div>' +
          '<div class="motion-yt-share-dialog">' +
          '<div class="motion-yt-share-head">' +
          '<h3 class="motion-yt-share-title">' + (i18n.shareTitle || 'Share') + '</h3>' +
          '<button type="button" class="motion-yt-share-close" aria-label="Close">&times;</button>' +
          '</div>' +
          '<div class="motion-yt-share-slider">' +
          '<button type="button" class="motion-yt-share-nav motion-yt-share-prev" aria-label="Previous share options">&lsaquo;</button>' +
          '<div class="motion-yt-share-options"></div>' +
          '<button type="button" class="motion-yt-share-nav motion-yt-share-next" aria-label="Next share options">&rsaquo;</button>' +
          '</div>' +
          '<div class="motion-yt-share-copy-row">' +
          '<input class="motion-yt-share-url" type="text" readonly>' +
          '<button type="button" class="motion-yt-share-copy">' + (i18n.copy || 'Copy') + '</button>' +
          '</div>' +
          '</div>';

        widget.appendChild(dialog);

        dialog.addEventListener('click', function (event) {
          if (
            event.target.closest('.motion-yt-share-close') ||
            event.target.classList.contains('motion-yt-share-backdrop')
          ) {
            closeShareDialog(dialog);
            return;
          }

          var navButton = event.target.closest('.motion-yt-share-nav');
          if (navButton) {
            var list = dialog.querySelector('.motion-yt-share-options');
            var direction = navButton.classList.contains('motion-yt-share-prev') ? -1 : 1;
            list.scrollBy({
              left: direction * Math.max(120, Math.floor(list.clientWidth * 0.75)),
              behavior: 'smooth',
            });
          }
        });

        return dialog;
      }

      function closeShareDialog(dialog) {
        if (!dialog) {
          return;
        }

        dialog.classList.remove('is-open');
        dialog.setAttribute('aria-hidden', 'true');
      }

      function renderShareOption(label, url, className) {
        return (
          '<a class="motion-yt-share-option ' +
          className +
          '" href="' +
          url +
          '" target="_blank" rel="noopener noreferrer">' +
          '<span class="motion-yt-share-icon">' +
          label.charAt(0) +
          '</span><span>' +
          label +
          '</span></a>'
        );
      }

      function updateShareNav(dialog) {
        var list = dialog.querySelector('.motion-yt-share-options');
        var prev = dialog.querySelector('.motion-yt-share-prev');
        var next = dialog.querySelector('.motion-yt-share-next');

        if (!list || !prev || !next) {
          return;
        }

        var maxScroll = Math.max(0, list.scrollWidth - list.clientWidth - 1);
        prev.disabled = list.scrollLeft <= 1;
        next.disabled = list.scrollLeft >= maxScroll;
        prev.setAttribute('aria-disabled', prev.disabled ? 'true' : 'false');
        next.setAttribute('aria-disabled', next.disabled ? 'true' : 'false');
      }

      function openShareDialog(videoTitle, url) {
        var dialog = getShareDialog();
        var options = dialog.querySelector('.motion-yt-share-options');
        var input = dialog.querySelector('.motion-yt-share-url');
        var copyBtn = dialog.querySelector('.motion-yt-share-copy');
        var videoId = (url.split('v=')[1] || '').split('&')[0] || '';
        var encodedUrl = encodeURIComponent(url);
        var encodedTitle = encodeURIComponent(videoTitle || document.title);

        options.innerHTML =
          renderShareOption(i18n.embed || 'Embed', 'https://www.youtube.com/embed/' + encodeURIComponent(videoId), 'motion-yt-share-embed') +
          renderShareOption(i18n.whatsApp || 'WhatsApp', 'https://api.whatsapp.com/send?text=' + encodedTitle + '%20' + encodedUrl, 'motion-yt-share-whatsapp') +
          renderShareOption(i18n.facebook || 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' + encodedUrl, 'motion-yt-share-facebook') +
          renderShareOption(i18n.x || 'X', 'https://twitter.com/intent/tweet?url=' + encodedUrl + '&text=' + encodedTitle, 'motion-yt-share-x') +
          renderShareOption(i18n.email || 'Email', 'mailto:?subject=' + encodedTitle + '&body=' + encodedUrl, 'motion-yt-share-email') +
          renderShareOption(i18n.reddit || 'Reddit', 'https://www.reddit.com/submit?url=' + encodedUrl + '&title=' + encodedTitle, 'motion-yt-share-reddit') +
          renderShareOption(i18n.pinterest || 'Pinterest', 'https://www.pinterest.com/pin/create/button/?url=' + encodedUrl + '&description=' + encodedTitle, 'motion-yt-share-pinterest') +
          renderShareOption(i18n.linkedIn || 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodedUrl, 'motion-yt-share-linkedin') +
          renderShareOption(i18n.tumblr || 'Tumblr', 'https://www.tumblr.com/widgets/share/tool?canonicalUrl=' + encodedUrl + '&title=' + encodedTitle, 'motion-yt-share-tumblr') +
          renderShareOption(i18n.telegram || 'Telegram', 'https://t.me/share/url?url=' + encodedUrl + '&text=' + encodedTitle, 'motion-yt-share-telegram');

        options.scrollLeft = 0;
        options.onscroll = function () {
          updateShareNav(dialog);
        };

        input.value = url;
        copyBtn.textContent = i18n.copy || 'Copy';
        copyBtn.classList.remove('is-copied');
        copyBtn.onclick = function () {
          copyText(url, function () {
            copyBtn.textContent = i18n.copied || 'Copied';
            copyBtn.classList.add('is-copied');
          });
        };

        dialog.classList.add('is-open');
        dialog.setAttribute('aria-hidden', 'false');
        setTimeout(function () {
          updateShareNav(dialog);
        }, 0);
        copyBtn.focus();
      }

      function setPressedState(button, isPressed) {
        if (!button || !button.hasAttribute('aria-pressed')) {
          return;
        }

        button.setAttribute('aria-pressed', isPressed ? 'true' : 'false');
      }

      function getFocusableModalElements() {
        if (!modal) {
          return [];
        }

        return Array.prototype.slice.call(
          modal.querySelectorAll(
            'a[href], button:not([disabled]), iframe, [tabindex]:not([tabindex="-1"])',
          ),
        );
      }

      function openModalPlayer(videoId) {
        if (!modal || !modalPlayer) {
          return;
        }

        lastFocusedElement = document.activeElement;
        stopAllPlayers();

        var iframe = createIframe(videoId);
        currentModalPlayer = iframe;
        modalPlayer.innerHTML = '';
        modalPlayer.appendChild(iframe);
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');

        if (modalClose) {
          modalClose.focus();
        }
      }

      function handleModalKeydown(e) {
        if (!isWidgetMounted()) {
          cleanupWidget();
          return;
        }

        var shareDialog = widget.querySelector('.motion-yt-share-modal.is-open');
        if (shareDialog && e.key === 'Escape') {
          closeShareDialog(shareDialog);
          return;
        }

        if (!modal || !modal.classList.contains('is-open')) {
          return;
        }

        if (e.key === 'Escape') {
          stopAllPlayers(true);
          return;
        }

        if (e.key !== 'Tab') {
          return;
        }

        var focusable = getFocusableModalElements();
        if (!focusable.length) {
          e.preventDefault();
          return;
        }

        var first = focusable[0];
        var last = focusable[focusable.length - 1];

        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
          return;
        }

        if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }

      function openInlinePlayer(stage, videoId) {
        if (!stage) {
          return;
        }

        stopAllPlayers();

        if (!stage.dataset.thumbHtml) {
          stage.dataset.thumbHtml = stage.innerHTML;
        }

        var iframe = createIframe(videoId);
        currentInlinePlayer = iframe;
        currentInlineVideoId = videoId;
        stage.innerHTML = '';
        stage.appendChild(iframe);
        setPlayingItem(videoId, true);
        bindIframeStateHandler(iframe, videoId);
      }

      function handleLauncher(el) {
        var videoId = el.getAttribute('data-video-id');
        var context = el.getAttribute('data-player-context');

        if (!videoId) {
          return;
        }

        if (openVideoIn === 'youtube') {
          openExternal(getWatchUrl(videoId));
          return;
        }

        if (openVideoIn === 'lightbox') {
          openModalPlayer(videoId);
          return;
        }

        if (context === 'inline') {
          var stage = el.closest('.motion-yt-main-player-stage');
          openInlinePlayer(stage, videoId);
        } else {
          openModalPlayer(videoId);
        }
      }

      function bindLaunchers() {
        var launchers = widget.querySelectorAll('.motion-yt-video-launcher');

        launchers.forEach(function (launcher) {
          if (launcher.dataset.motionYtLauncherBound === 'yes') {
            return;
          }

          launcher.dataset.motionYtLauncherBound = 'yes';

          launcher.addEventListener(
            'click',
            function (event) {
              claimEditorEvent(event);
              handleLauncher(launcher);
            },
            isElementorEditMode,
          );

          launcher.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              handleLauncher(launcher);
            }
          });
        });
      }

      function bindPlaylistItems() {
        var items = widget.querySelectorAll('.motion-yt-playlist-item');
        if (!items.length) {
          return;
        }

        var playlistLayout = widget.querySelector('.motion-yt-playlist-layout');
        var usePlaylistLightbox =
          openVideoIn === 'lightbox' ||
          (playlistLayout &&
            playlistLayout.getAttribute('data-playlist-lightbox') === 'yes');
        var playbackBehavior =
          playlistLayout &&
          playlistLayout.getAttribute('data-playback-behavior') === 'click'
            ? 'click'
            : 'autoplay';
        var stage = widget.querySelector('.motion-yt-main-player-stage');
        var titleEl = widget.querySelector('.motion-yt-main-title');
        var metaEl = widget.querySelector('.motion-yt-main-meta');
        var descriptionEl = widget.querySelector('.motion-yt-main-description');
        var channelEl = widget.querySelector('.motion-yt-main-channel');
        var showDuration =
          playlistLayout &&
          playlistLayout.getAttribute('data-show-duration') === 'yes';
        var likeButton = widget.querySelector(
          '.motion-yt-main-action-btn[data-action="like"]',
        );
        var shareButton = widget.querySelector(
          '.motion-yt-main-action-btn[data-action="share"]',
        );

        function refreshActionButtons(videoId, title, likeCount) {
          [likeButton, shareButton].forEach(function (button) {
            if (!button) {
              return;
            }
            button.setAttribute('data-video-id', videoId);
            button.setAttribute('data-video-title', title);
          });

          setButtonCount(likeButton, likeCount);
          updateLocalActionState(likeButton, videoId);
        }

        function updateLocalActionState(button, videoId) {
          if (!button || button.getAttribute('data-click-behavior') !== 'local') {
            return;
          }

          var state = widget.motionYTLikeState || {};
          var isActive = !!state[videoId];
          var defaultText = button.getAttribute('data-default-text') || '';
          var activeText = button.getAttribute('data-active-text') || defaultText;

          button.classList.toggle('is-active', isActive);
          setPressedState(button, isActive);
          setButtonLabel(button, isActive ? activeText : defaultText);

        }

        function renderLinkedText(container, className, text, url, target, rel) {
          if (!container) {
            return null;
          }

          container.innerHTML = '';

          if (url) {
            var link = document.createElement('a');
            link.className = className;
            link.href = url;
            if (target) {
              link.target = target;
            }
            if (rel) {
              link.rel = rel;
            }
            link.textContent = text;
            container.appendChild(link);
            return link;
          }

          container.textContent = text;
          return container;
        }

        function renderChannelLink(currentEl, text, url, target, rel) {
          if (!currentEl) {
            return null;
          }

          var nextEl = document.createElement(url ? 'a' : 'span');
          nextEl.className = 'motion-yt-main-channel';
          nextEl.textContent = text;

          if (url) {
            nextEl.href = url;
            if (target) {
              nextEl.target = target;
            }
            if (rel) {
              nextEl.rel = rel;
            }
          }

          currentEl.replaceWith(nextEl);
          return nextEl;
        }

        function activateItem(item, options) {
          var activationOptions = options || {};

          items.forEach(function (i) {
            i.classList.remove('is-active');
            i.setAttribute('aria-current', 'false');
            i.setAttribute('aria-selected', 'false');
          });

          item.classList.add('is-active');
          item.setAttribute('aria-current', 'true');
          item.setAttribute('aria-selected', 'true');

          var videoId = item.getAttribute('data-video-id') || '';
          var title = item.getAttribute('data-title') || '';
          var titleUrl = item.getAttribute('data-title-url') || '';
          var titleTarget = item.getAttribute('data-title-target') || '';
          var titleRel = item.getAttribute('data-title-rel') || '';
          var meta = item.getAttribute('data-meta') || '';
          var description = item.getAttribute('data-description') || '';
          var thumb = item.getAttribute('data-thumb') || '';
          var duration = item.getAttribute('data-duration') || '';
          var channelTitle = item.getAttribute('data-channel-title') || '';
          var channelUrl = item.getAttribute('data-channel-url') || '';
          var channelTarget = item.getAttribute('data-channel-target') || '';
          var channelRel = item.getAttribute('data-channel-rel') || '';
          var likeCount = item.getAttribute('data-like-count') || '';

          if (titleEl) {
            renderLinkedText(
              titleEl,
              'motion-yt-main-title-link',
              title,
              titleUrl,
              titleTarget,
              titleRel,
            );
          }

          if (metaEl) {
            metaEl.textContent = meta;
          }

          if (descriptionEl) {
            descriptionEl.textContent = description;
            descriptionEl.hidden = !description;
          }

          if (channelEl) {
            channelEl = renderChannelLink(
              channelEl,
              channelTitle,
              channelUrl,
              channelTarget,
              channelRel,
            );
          }

          refreshActionButtons(videoId, title, likeCount);

          if (openVideoIn === 'youtube' && !activationOptions.suppressOpen) {
            openExternal(getWatchUrl(videoId));
            return;
          }

          if (usePlaylistLightbox && !activationOptions.suppressOpen) {
            openModalPlayer(videoId);
            return;
          }

          if (stage) {
            stage.innerHTML = '';
            stage.appendChild(
              createMainThumb(videoId, title, thumb, showDuration ? duration : ''),
            );
            delete stage.dataset.thumbHtml;
            bindLaunchers();
            bindThumbnailFallbacks(stage);
            if (openVideoIn === 'inline' && playbackBehavior === 'autoplay') {
              openInlinePlayer(stage, videoId);
            }
          }

          if (!activationOptions.silent) {
            announce(
              (i18n.selectedVideo || 'Selected video: %s').replace('%s', title),
            );
          }
        }

        widget.motionYTActivatePlaylistItem = activateItem;

        items.forEach(function (item) {
          item.addEventListener(
            'click',
            function (event) {
              claimEditorEvent(event);

              if (event.target.closest('a')) {
                return;
              }

              var itemVideoId = item.getAttribute('data-video-id') || '';

              if (
                openVideoIn === 'inline' &&
                currentInlinePlayer &&
                currentInlineVideoId === itemVideoId
              ) {
                if (item.classList.contains('is-playing')) {
                  pauseInlinePlayer();
                } else {
                  playInlinePlayer();
                }
                return;
              }

              activateItem(item);
            },
            isElementorEditMode,
          );

          item.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              var itemVideoId = item.getAttribute('data-video-id') || '';

              if (
                openVideoIn === 'inline' &&
                currentInlinePlayer &&
                currentInlineVideoId === itemVideoId
              ) {
                if (item.classList.contains('is-playing')) {
                  pauseInlinePlayer();
                } else {
                  playInlinePlayer();
                }
                return;
              }

              activateItem(item);
              return;
            }

            if (
              e.key !== 'ArrowRight' &&
              e.key !== 'ArrowDown' &&
              e.key !== 'ArrowLeft' &&
              e.key !== 'ArrowUp' &&
              e.key !== 'Home' &&
              e.key !== 'End'
            ) {
              return;
            }

            e.preventDefault();

            var visibleItems = Array.prototype.slice
              .call(items)
              .filter(function (visibleItem) {
                return visibleItem.style.display !== 'none';
              });
            var currentIndex = visibleItems.indexOf(item);
            var targetIndex = currentIndex;

            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
              targetIndex = Math.min(visibleItems.length - 1, currentIndex + 1);
            } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
              targetIndex = Math.max(0, currentIndex - 1);
            } else if (e.key === 'Home') {
              targetIndex = 0;
            } else if (e.key === 'End') {
              targetIndex = visibleItems.length - 1;
            }

            if (visibleItems[targetIndex]) {
              visibleItems[targetIndex].focus();
              activateItem(visibleItems[targetIndex]);
            }
          });
        });

        var initialItem =
          widget.querySelector('.motion-yt-playlist-item.is-active') ||
          items[0];
        if (initialItem) {
          var initialVideoId = initialItem.getAttribute('data-video-id') || '';
          var initialTitle = initialItem.getAttribute('data-title') || '';
          var initialLikeCount = initialItem.getAttribute('data-like-count') || '';
          refreshActionButtons(initialVideoId, initialTitle, initialLikeCount);
        }
      }

      function bindPlaylistSlider() {
        var layout = widget.querySelector('.motion-yt-playlist-layout');
        if (!layout) {
          return;
        }

        var navType = layout.getAttribute('data-playlist-nav-type');
        if (navType !== 'slider') {
          return;
        }

        var usePlaylistLightbox =
          openVideoIn === 'lightbox' ||
          layout.getAttribute('data-playlist-lightbox') === 'yes';
        var viewport = layout.querySelector(
          '.motion-yt-playlist-items-viewport',
        );
        var track = layout.querySelector('.motion-yt-playlist-items-track');
        var prevBtn = layout.querySelector('.motion-yt-playlist-prev');
        var nextBtn = layout.querySelector('.motion-yt-playlist-next');

        if (!viewport || !track) {
          return;
        }

        var position = 0;

        function getVisibleCount() {
          var desktop = parseInt(
            layout.getAttribute('data-playlist-visible-desktop') || '3',
            10,
          );
          var tablet = parseInt(
            layout.getAttribute('data-playlist-visible-tablet') || '2',
            10,
          );
          var mobile = parseInt(
            layout.getAttribute('data-playlist-visible-mobile') || '1',
            10,
          );
          var w = window.innerWidth;

          if (w <= 767) {
            return mobile;
          }
          if (w <= 1024) {
            return tablet;
          }
          return desktop;
        }

        function getVisibleItems() {
          var items = Array.prototype.slice.call(
            track.querySelectorAll('.motion-yt-playlist-item'),
          );
          return items.filter(function (item) {
            return item.style.display !== 'none';
          });
        }

        function updatePlaylistSliderInner() {
          var visibleCount = getVisibleCount();
          var visibleItems = getVisibleItems();

          if (!visibleItems.length) {
            position = 0;
            track.style.transform = 'translate3d(0,0,0)';
            return;
          }

          visibleCount = Math.max(1, Math.min(visibleCount, visibleItems.length));

          var trackStyles = window.getComputedStyle(track);
          var gap = parseFloat(trackStyles.columnGap || trackStyles.gap || 16);
          if (isNaN(gap)) {
            gap = 16;
          }

          var viewportWidth = viewport.clientWidth;
          var totalGap = gap * (visibleCount - 1);
          var itemWidth = Math.max(1, Math.floor(
            (viewportWidth - totalGap) / visibleCount,
          ));

          visibleItems.forEach(function (item) {
            item.style.flex = '0 0 ' + itemWidth + 'px';
            item.style.width = itemWidth + 'px';
            item.style.minWidth = itemWidth + 'px';
            item.style.maxWidth = itemWidth + 'px';
            item.style.height = 'auto';
            item.style.minHeight = '';
            item.style.maxHeight = '';
          });

          var activeItem = track.querySelector('.motion-yt-playlist-item.is-active');
          var activeIndex = visibleItems.indexOf(activeItem);
          if (activeIndex >= 0) {
            if (activeIndex < position) {
              position = activeIndex;
            } else if (activeIndex >= position + visibleCount) {
              position = activeIndex - visibleCount + 1;
            }
          }

          var maxIndex = Math.max(0, visibleItems.length - visibleCount);
          if (position > maxIndex) {
            position = maxIndex;
          }

          var translateX = position * (itemWidth + gap);
          track.style.transform = 'translate3d(-' + translateX + 'px,0,0)';

          if (prevBtn) {
            prevBtn.disabled = position <= 0;
            prevBtn.setAttribute('aria-disabled', position <= 0 ? 'true' : 'false');
          }

          if (nextBtn) {
            nextBtn.disabled = position >= maxIndex;
            nextBtn.setAttribute(
              'aria-disabled',
              position >= maxIndex ? 'true' : 'false',
            );
          }
        }

        function activateAdjacentItem(direction) {
          var visibleItems = getVisibleItems();
          if (!visibleItems.length) {
            return;
          }

          var activeItem = track.querySelector('.motion-yt-playlist-item.is-active');
          var activeIndex = visibleItems.indexOf(activeItem);
          if (activeIndex < 0) {
            activeIndex = 0;
          }

          var targetIndex = Math.max(
            0,
            Math.min(visibleItems.length - 1, activeIndex + direction),
          );

          if (targetIndex === activeIndex) {
            announce(
              direction < 0
                ? i18n.sliderStart || 'You are at the first playlist item.'
                : i18n.sliderEnd || 'You are at the last playlist item.',
            );
            return;
          }

          if (
            (usePlaylistLightbox || openVideoIn === 'youtube') &&
            typeof widget.motionYTActivatePlaylistItem === 'function'
          ) {
            widget.motionYTActivatePlaylistItem(visibleItems[targetIndex], {
              suppressOpen: true,
            });
            updatePlaylistSliderInner();
            return;
          }

          visibleItems[targetIndex].click();
          updatePlaylistSliderInner();
        }

        if (prevBtn) {
          prevBtn.addEventListener(
            'click',
            function (event) {
              claimEditorEvent(event);
              activateAdjacentItem(-1);
            },
            isElementorEditMode,
          );
        }

        if (nextBtn) {
          nextBtn.addEventListener(
            'click',
            function (event) {
              claimEditorEvent(event);
              activateAdjacentItem(1);
            },
            isElementorEditMode,
          );
        }

        function handleResize() {
          if (!isWidgetMounted()) {
            cleanupWidget();
            return;
          }

          updatePlaylistSliderInner();
        }

        window.addEventListener('resize', handleResize);
        cleanupCallbacks.push(function () {
          window.removeEventListener('resize', handleResize);
        });
        widget.motionYTActivateAdjacentPlaylistItem = activateAdjacentItem;
        widget.motionYTUpdatePlaylistSlider = updatePlaylistSliderInner;
        setTimeout(updatePlaylistSliderInner, 50);
      }

      function bindPlaylistSearch() {
        var search = widget.querySelector('.motion-yt-playlist-search');
        var status = widget.querySelector('.motion-yt-playlist-search-status');
        var items = Array.prototype.slice.call(
          widget.querySelectorAll('.motion-yt-playlist-item'),
        );

        if (!search || !items.length) {
          return;
        }

        search.addEventListener('input', function () {
          var query = search.value.trim().toLowerCase();
          var firstVisible = null;
          var visibleCount = 0;
          var activeItem = widget.querySelector('.motion-yt-playlist-item.is-active');

          items.forEach(function (item) {
            var haystack = item.getAttribute('data-search-text') || '';
            var isVisible = !query || haystack.indexOf(query) !== -1;
            item.style.display = isVisible ? '' : 'none';
            item.setAttribute('aria-hidden', isVisible ? 'false' : 'true');
            item.tabIndex = isVisible ? 0 : -1;

            if (isVisible && !firstVisible) {
              firstVisible = item;
            }

            if (isVisible) {
              visibleCount += 1;
            }
          });

          if (status) {
            status.textContent =
              visibleCount > 0
                ? ''
                : i18n.noSearchResults || 'No matching videos found.';
            status.hidden = visibleCount > 0;
          }

          if (
            activeItem &&
            activeItem.style.display === 'none' &&
            firstVisible &&
            typeof widget.motionYTActivatePlaylistItem === 'function'
          ) {
            widget.motionYTActivatePlaylistItem(firstVisible, {
              suppressOpen: true,
            });
          }

          if (typeof widget.motionYTUpdatePlaylistSlider === 'function') {
            widget.motionYTUpdatePlaylistSlider();
          }
        });
      }

      function bindActionButtons() {
        var actions = widget.querySelectorAll(
          '.motion-yt-main-action-btn[data-action], .motion-yt-subscribe-btn[data-action]',
        );
        if (!actions.length) {
          return;
        }

        actions.forEach(function (button) {
          if (button.dataset.motionYtActionBound === 'yes') {
            return;
          }

          button.dataset.motionYtActionBound = 'yes';

          button.addEventListener(
            'click',
            function (event) {
              claimEditorEvent(event);

              var action = button.getAttribute('data-action');
              var videoId = button.getAttribute('data-video-id') || '';
              var videoTitle = button.getAttribute('data-video-title') || '';
              var actionUrl = getWatchUrl(videoId);

            if (action === 'like') {
              if (button.getAttribute('data-click-behavior') === 'local') {
                var likeState = widget.motionYTLikeState || {};
                likeState[videoId] = !likeState[videoId];
                widget.motionYTLikeState = likeState;
                button.classList.toggle('is-active', !!likeState[videoId]);
                setPressedState(button, !!likeState[videoId]);
                setButtonLabel(
	                  button,
	                  likeState[videoId]
	                    ? button.getAttribute('data-active-text') ||
                        i18n.liked ||
                        'Liked'
	                    : button.getAttribute('data-default-text') ||
                        i18n.like ||
                        'Like',
	                );
                return;
              }

              openExternal(actionUrl);
              return;
            }

            if (action === 'share') {
              openShareDialog(videoTitle, actionUrl);
              return;
            }

            if (action === 'subscribe') {
              var subscribeUrl =
                button.getAttribute('data-subscribe-url') || '';
	              var defaultText =
	                button.getAttribute('data-default-text') ||
	                i18n.subscribe ||
	                'Subscribe';
	              var subscribedText =
	                button.getAttribute('data-subscribed-text') ||
	                i18n.subscribed ||
	                'Subscribed';
              button.classList.toggle('is-subscribed');
              setPressedState(button, button.classList.contains('is-subscribed'));
              setButtonLabel(
                button,
                button.classList.contains('is-subscribed')
                  ? subscribedText
                  : defaultText,
              );

              if (subscribeUrl && button.classList.contains('is-subscribed')) {
                openExternal(subscribeUrl);
              }
                return;
              }
            },
            isElementorEditMode,
          );
        });
      }

      function bindEditorDelegatedInteractions() {
        if (
          !isElementorEditMode ||
          widget.dataset.motionYtEditorDelegateBound === 'yes'
        ) {
          return;
        }

        widget.dataset.motionYtEditorDelegateBound = 'yes';

        widget.addEventListener(
          'click',
          function (event) {
            var modalCloser = event.target.closest(
              '.motion-yt-modal-close, .motion-yt-modal-backdrop',
            );

            if (modalCloser && widget.contains(modalCloser)) {
              claimEditorEvent(event);
              stopAllPlayers(true);
              return;
            }

            var navButton = event.target.closest('.motion-yt-playlist-nav-btn');
            if (navButton && widget.contains(navButton)) {
              claimEditorEvent(event);

              if (
                typeof widget.motionYTActivateAdjacentPlaylistItem ===
                'function'
              ) {
                widget.motionYTActivateAdjacentPlaylistItem(
                  navButton.classList.contains('motion-yt-playlist-prev')
                    ? -1
                    : 1,
                );
              }

              if (typeof widget.motionYTUpdatePlaylistSlider === 'function') {
                widget.motionYTUpdatePlaylistSlider();
              }
              return;
            }

            var launcher = event.target.closest('.motion-yt-video-launcher');
            if (launcher && widget.contains(launcher)) {
              claimEditorEvent(event);
              handleLauncher(launcher);
              return;
            }

            var item = event.target.closest('.motion-yt-playlist-item');
            if (!item || !widget.contains(item) || event.target.closest('a')) {
              return;
            }

            claimEditorEvent(event);

            var itemVideoId = item.getAttribute('data-video-id') || '';
            if (
              openVideoIn === 'inline' &&
              currentInlinePlayer &&
              currentInlineVideoId === itemVideoId
            ) {
              if (item.classList.contains('is-playing')) {
                pauseInlinePlayer();
              } else {
                playInlinePlayer();
              }
              return;
            }

            if (typeof widget.motionYTActivatePlaylistItem === 'function') {
              widget.motionYTActivatePlaylistItem(item);
            }
          },
          true,
        );
      }

      if (modalClose) {
        modalClose.addEventListener(
          'click',
          function (event) {
            claimEditorEvent(event);
            stopAllPlayers(true);
          },
          isElementorEditMode,
        );
      }

      if (modalBackdrop) {
        modalBackdrop.addEventListener(
          'click',
          function (event) {
            claimEditorEvent(event);
            stopAllPlayers(true);
          },
          isElementorEditMode,
        );
      }

      document.addEventListener('keydown', handleModalKeydown);
      cleanupCallbacks.push(function () {
        document.removeEventListener('keydown', handleModalKeydown);
      });

      bindLaunchers();
      bindPlaylistItems();
      bindPlaylistSlider();
      bindPlaylistSearch();
      bindActionButtons();
      bindEditorDelegatedInteractions();
      bindThumbnailFallbacks(widget);
    });
  }

  function initAll() {
    initMotionYTWidget(document);
  }

  function observeWidgetRenders() {
    if (!window.MutationObserver || window.motionYTWidgetObserver) {
      return;
    }

    window.motionYTWidgetObserver = new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        Array.prototype.slice.call(mutation.addedNodes).forEach(function (node) {
          if (!node || node.nodeType !== 1) {
            return;
          }

          if (
            node.matches &&
            (node.matches('.motion-yt-widget') ||
              node.querySelector('.motion-yt-widget'))
          ) {
            initMotionYTWidget(node);
          }
        });
      });
    });

    window.motionYTWidgetObserver.observe(document.body, {
      childList: true,
      subtree: true,
    });
  }

  window.motionYTInitWidget = initMotionYTWidget;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      initAll();
      observeWidgetRenders();
    });
  } else {
    // Small delay to ensure everything is loaded
    setTimeout(initAll, 100);
    observeWidgetRenders();
  }

  if (window.elementorFrontend && window.elementorFrontend.hooks) {
    window.elementorFrontend.hooks.addAction(
      'frontend/element_ready/motion_youtube_video_slider_playlist.default',
      function ($scope) {
        if ($scope && $scope[0]) {
          initMotionYTWidget($scope[0], true);
        }
      },
    );

    window.elementorFrontend.hooks.addAction(
      'frontend/element_ready/global',
      function ($scope) {
        if ($scope && $scope[0]) {
          initMotionYTWidget($scope[0]);
        }
      },
    );
  } else if (window.self === window.top) {
    // If not in Elementor frontend context and not in iframe, initialize globally
    initMotionYTWidget(document);
  }
})(jQuery);
