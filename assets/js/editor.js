(function ($) {
  'use strict';

  var config = window.motionYTVSPEditor || {};
  var strings = config.strings || {};
  var updateStatusTimer = null;

  function getPanel($button) {
    return $button.closest('#elementor-controls, .elementor-panel, body');
  }

  function getControlField($panel, name) {
    return $panel
      .find('.elementor-control-' + name + ' [data-setting="' + name + '"]')
      .first();
  }

  function getControlValue($panel, name) {
    var $field = getControlField($panel, name);
    return $field.length ? $.trim($field.val() || '') : '';
  }

  function setControlValue($panel, name, value) {
    var $field = getControlField($panel, name);
    if (!$field.length) {
      return false;
    }

    $field.val(value).trigger('input').trigger('change');
    return true;
  }

  function setSelectedPlaylistIds($panel, ids) {
    setControlValue($panel, 'selected_playlist_ids', ids.join('\n'));
  }

  function getSelectedPlaylistIds($panel) {
    var value = getControlValue($panel, 'selected_playlist_ids');

    if (!value) {
      return [];
    }

    return value
      .split(/[\r\n,]+/)
      .map(function (item) {
        return $.trim(item);
      })
      .filter(Boolean);
  }

  function formatVideoCount(count) {
    var template = strings.videoCount || '%s videos';
    return template.replace('%s', String(count || 0));
  }

  function renderPlaylists($selector, playlists, selectedIds) {
    var $results = $selector.find('.motion-yt-playlist-picker-results');
    var selectedMap = {};

    selectedIds.forEach(function (id) {
      selectedMap[id] = true;
    });

    if (!playlists.length) {
      $results.html(
        '<p class="motion-yt-playlist-picker-empty">' +
          (strings.empty ||
            'No public playlists were found for this channel.') +
          '</p>',
      );
      return;
    }

    var html = '<div class="motion-yt-playlist-picker-list">';

    playlists.forEach(function (playlist) {
      var id = playlist.id || '';
      var title = playlist.title || id;
      var checked = selectedMap[id] ? ' checked' : '';

      html += '<label class="motion-yt-playlist-picker-item">';
      html +=
        '<input type="checkbox" value="' +
        $('<div>').text(id).html() +
        '"' +
        checked +
        '>';
      html += '<span class="motion-yt-playlist-picker-text">';
      html += '<strong>' + $('<div>').text(title).html() + '</strong>';
      html +=
        '<small>' +
        $('<div>').text(formatVideoCount(playlist.video_count)).html() +
        '</small>';
      html += '</span>';
      html += '</label>';
    });

    html += '</div>';
    $results.html(html);
  }

  $(document).on('click', '.motion-yt-fetch-playlists', function () {
    var $button = $(this);
    var $selector = $button.closest('.motion-yt-editor-playlist-selector');
    var $panel = getPanel($button);
    var $status = $selector.find('.motion-yt-playlist-picker-status');
    var apiKey = getControlValue($panel, 'api_key');
    var channelId = getControlValue($panel, 'channel_id');

    if (!apiKey || !channelId) {
      $status.text(
        strings.missingFields ||
          'Enter a YouTube API key and Channel ID first.',
      );
      return;
    }

    $button.prop('disabled', true);
    $status.text(strings.loading || 'Fetching playlists...');

    $.ajax({
      url: config.ajaxUrl,
      method: 'POST',
      dataType: 'json',
      data: {
        action: 'motion_yt_vsp_fetch_playlists',
        nonce: config.nonce,
        api_key: apiKey,
        channel_id: channelId,
      },
    })
      .done(function (response) {
        if (!response || !response.success) {
          $status.text(
            (response && response.data && response.data.message) ||
              strings.error ||
              'Could not fetch playlists.',
          );
          return;
        }

        renderPlaylists(
          $selector,
          response.data.playlists || [],
          getSelectedPlaylistIds($panel),
        );
        $status.text('');
      })
      .fail(function (xhr) {
        var message = strings.error || 'Could not fetch playlists.';

        if (
          xhr.responseJSON &&
          xhr.responseJSON.data &&
          xhr.responseJSON.data.message
        ) {
          message = xhr.responseJSON.data.message;
        }

        $status.text(message);
      })
      .always(function () {
        $button.prop('disabled', false);
      });
  });

  $(document).on('click', '.motion-yt-update-data', function () {
    var $button = $(this);
    var $panel = getPanel($button);
    var $status = $button
      .closest('.motion-yt-editor-update-data')
      .find('.motion-yt-update-data-status');

    if (updateStatusTimer) {
      clearTimeout(updateStatusTimer);
      updateStatusTimer = null;
    }

    $button.prop('disabled', true);
    $status
      .removeClass('is-success')
      .text(strings.updating || 'Updating data...');

    $.ajax({
      url: config.ajaxUrl,
      method: 'POST',
      dataType: 'json',
      data: {
        action: 'motion_yt_vsp_update_data',
        nonce: config.nonce,
      },
    })
      .done(function (response) {
        if (!response || !response.success) {
          $status.text(
            (response && response.data && response.data.message) ||
              strings.updateFailed ||
              'Could not update data.',
          );
          return;
        }

        $status
          .addClass('is-success')
          .text(strings.updated || 'Cache cleared. Refreshing preview...');
        updateStatusTimer = setTimeout(function () {
          $status.removeClass('is-success').text('');
          updateStatusTimer = null;
        }, 5000);

        if (
          !setControlValue($panel, 'data_refresh_token', String(Date.now())) &&
          window.elementor &&
          typeof window.elementor.reloadPreview === 'function'
        ) {
          window.elementor.reloadPreview();
        }
      })
      .fail(function (xhr) {
        var message = strings.updateFailed || 'Could not update data.';

        if (
          xhr.responseJSON &&
          xhr.responseJSON.data &&
          xhr.responseJSON.data.message
        ) {
          message = xhr.responseJSON.data.message;
        }

        $status.text(message);
      })
      .always(function () {
        $button.prop('disabled', false);
      });
  });

  $(document).on(
    'change',
    '.motion-yt-playlist-picker-results input[type="checkbox"]',
    function () {
      var $selector = $(this).closest('.motion-yt-editor-playlist-selector');
      var $panel = getPanel($(this));
      var ids = [];

      $selector.find('input[type="checkbox"]:checked').each(function () {
        ids.push($(this).val());
      });

      setSelectedPlaylistIds($panel, ids);
    },
  );
})(jQuery);
