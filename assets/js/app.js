(() => {
  'use strict';

  const root = document.documentElement;

  function setTheme(theme, save = true) {
    const isDark = theme === 'dark';
    root.dataset.theme = isDark ? 'dark' : 'light';
    root.style.colorScheme = isDark ? 'dark' : 'light';
    if (save) {
      localStorage.setItem('yk-theme', root.dataset.theme);
    }
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      const icon = button.querySelector('i');
      button.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
      button.title = isDark ? 'Mode terang' : 'Mode gelap';
      if (icon) icon.className = isDark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
      const label = button.querySelector('.theme-toggle-label, .theme-text');
      if (label) {
        label.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
      }
    });
  }
  window.setTheme = setTheme;

  function closeAllModals() {
    document.querySelectorAll('.modal.open').forEach(modal => modal.classList.remove('open'));
    document.body.classList.remove('modal-lock');
  }

  let currentPlayingVnAudio = null;

  const formatVnDuration = seconds => {
    if (!seconds || isNaN(seconds) || seconds <= 0) return '0:00';
    const m = Math.floor(seconds / 60);
    const s = Math.floor(seconds % 60);
    return `${m}:${s < 10 ? '0' : ''}${s}`;
  };

  const setupVnAudioEvents = (player, audio) => {
    if (!player || !audio || audio._vnBound) return;
    audio._vnBound = true;

    const btn = player.querySelector('[data-vn-toggle]');
    const fill = player.querySelector('[data-vn-progress]');
    const timeEl = player.querySelector('[data-vn-time]');

    const getTotalDuration = () => {
      if (audio.duration && isFinite(audio.duration) && audio.duration > 0) {
        return audio.duration;
      }
      const d = parseFloat(player.dataset.duration);
      return (!isNaN(d) && d > 0) ? d : 0;
    };

    const updateTimeDisplay = () => {
      const total = getTotalDuration();
      if (!timeEl) return;
      if (audio.paused && (audio.currentTime === 0 || isNaN(audio.currentTime))) {
        timeEl.textContent = formatVnDuration(total);
      } else {
        timeEl.textContent = total > 0
          ? `${formatVnDuration(audio.currentTime)} / ${formatVnDuration(total)}`
          : formatVnDuration(audio.currentTime);
      }
    };

    audio.addEventListener('loadedmetadata', () => {
      if (audio.duration && isFinite(audio.duration) && audio.duration > 0) {
        player.dataset.duration = String(Math.round(audio.duration));
        updateTimeDisplay();
      }
    });

    audio.addEventListener('timeupdate', () => {
      const total = getTotalDuration();
      if (total > 0 && fill) {
        const pct = Math.min(100, Math.max(0, (audio.currentTime / total) * 100));
        fill.style.width = `${pct}%`;
      }
      updateTimeDisplay();
    });

    const onPauseOrStop = () => {
      player.classList.remove('is-playing');
      if (btn) {
        btn.innerHTML = '<i class="fa-solid fa-play"></i>';
        btn.setAttribute('title', 'Putar');
        btn.setAttribute('aria-label', 'Putar Voice Note');
      }
      if (currentPlayingVnAudio === audio) currentPlayingVnAudio = null;
    };

    audio.addEventListener('pause', onPauseOrStop);

    audio.addEventListener('ended', () => {
      onPauseOrStop();
      if (fill) fill.style.width = '0%';
      const total = getTotalDuration();
      if (timeEl) timeEl.textContent = formatVnDuration(total);
    });
  };

  const initAllVnPlayers = (container = document) => {
    container.querySelectorAll('[data-vn-player]').forEach(player => {
      const audio = player.querySelector('audio');
      if (audio) setupVnAudioEvents(player, audio);
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.reveal').forEach(element => element.classList.add('is-visible'));
    setTheme(root.dataset.theme || localStorage.getItem('yk-theme') || 'light', false);
    initAllVnPlayers();

    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
      const sidebarScrollKey = 'yk-sidebar-scroll';
      const savedSidebarScroll = sessionStorage.getItem(sidebarScrollKey);
      if (savedSidebarScroll !== null) sidebar.scrollTop = Number(savedSidebarScroll);
      sidebar.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => {
          sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
        });
      });
    }

    const loginCard = document.querySelector('[data-login-card]');
    const supportsHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const reducesMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (loginCard && supportsHover && !reducesMotion) {
      loginCard.addEventListener('pointermove', event => {
        const bounds = loginCard.getBoundingClientRect();
        const horizontal = (event.clientX - bounds.left) / bounds.width * 2 - 1;
        const vertical = (event.clientY - bounds.top) / bounds.height * 2 - 1;
        loginCard.style.setProperty('--login-tilt-x', `${horizontal * 5}deg`);
        loginCard.style.setProperty('--login-tilt-y', `${vertical * -5}deg`);
        loginCard.classList.add('is-pointer-active');
      });
      loginCard.addEventListener('pointerleave', () => {
        loginCard.classList.remove('is-pointer-active');
        loginCard.style.setProperty('--login-tilt-x', '0deg');
        loginCard.style.setProperty('--login-tilt-y', '0deg');
      });
    }

    document.querySelectorAll('.toast').forEach(toast => {
      window.setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-8px)';
        window.setTimeout(() => toast.remove(), 350);
      }, 4200);
    });

    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', event => {
        if (!form.checkValidity()) {
          event.preventDefault();
          form.classList.add('has-validation-error');
          form.reportValidity();
        }
      });
    });

    const communityChat = document.querySelector('[data-community-chat]');
    const chatFeed = communityChat?.querySelector('[data-chat-feed]');
    if (communityChat && chatFeed) {
      const feedUrl = communityChat.dataset.feedUrl;
      const currentUserId = Number(communityChat.dataset.currentUser);
      const chatForm = communityChat.querySelector('.community-chat-form');
      const replyInput = chatForm?.querySelector('[data-reply-input]');
      const replying = chatForm?.querySelector('[data-replying]');
      const replyingName = chatForm?.querySelector('[data-replying-name]');
      const messageInput = chatForm?.querySelector('#chat-message-input');
      const photoInput = chatForm?.querySelector('#chat-photo-input');
      const docInput = chatForm?.querySelector('#chat-doc-input');
      const voiceInput = chatForm?.querySelector('#chat-voice-input');
      const voiceDurationInput = chatForm?.querySelector('#chat-voice-duration');
      const previewTray = chatForm?.querySelector('#chat-preview-tray');
      const previewContent = chatForm?.querySelector('#chat-preview-content');
      const btnCancelAttachment = chatForm?.querySelector('#btn-cancel-attachment');
      const btnAttachPhoto = chatForm?.querySelector('#btn-attach-photo');
      const btnAttachDoc = chatForm?.querySelector('#btn-attach-doc');
      const btnStartRecord = chatForm?.querySelector('#btn-start-record');
      const recordingBar = chatForm?.querySelector('#chat-recording-bar');
      const recordingTimer = chatForm?.querySelector('#recording-timer');
      const btnCancelRecord = chatForm?.querySelector('#btn-cancel-record');
      const btnStopRecord = chatForm?.querySelector('#btn-stop-record');
      const inputRow = chatForm?.querySelector('#chat-input-row');
      let lastMessageId = Number(chatFeed.dataset.lastMessageId || 0);
      chatFeed.scrollTop = chatFeed.scrollHeight;

      const formatBytes = (bytes) => {
        if (!bytes || bytes <= 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(1024));
        return (bytes / Math.pow(1024, i)).toFixed(1) + ' ' + (units[i] || 'B');
      };

      const formatDuration = (seconds) => {
        if (!seconds || seconds <= 0) return '0:00';
        const m = Math.floor(seconds / 60);
        const s = Math.floor(seconds % 60);
        return `${m}:${s < 10 ? '0' : ''}${s}`;
      };

      const clearReply = () => {
        if (!replyInput || !replying) return;
        replyInput.value = '0';
        replying.hidden = true;
      };

      let activePreviewUrl = null;
      const clearAttachments = () => {
        if (photoInput) photoInput.value = '';
        if (docInput) docInput.value = '';
        if (voiceInput) voiceInput.value = '';
        if (voiceDurationInput) voiceDurationInput.value = '0';
        if (activePreviewUrl) {
          if (currentPlayingVnAudio && currentPlayingVnAudio.src === activePreviewUrl) {
            try { currentPlayingVnAudio.pause(); } catch { }
            currentPlayingVnAudio = null;
          }
          URL.revokeObjectURL(activePreviewUrl);
          activePreviewUrl = null;
        }
        if (previewContent) previewContent.innerHTML = '';
        if (previewTray) previewTray.hidden = true;
      };

      btnCancelAttachment?.addEventListener('click', clearAttachments);

      // Photo picker
      btnAttachPhoto?.addEventListener('click', () => {
        photoInput?.click();
      });

      photoInput?.addEventListener('change', () => {
        const file = photoInput.files?.[0];
        if (!file) return;
        if (docInput) docInput.value = '';
        if (voiceInput) voiceInput.value = '';
        if (activePreviewUrl) URL.revokeObjectURL(activePreviewUrl);
        activePreviewUrl = URL.createObjectURL(file);

        if (previewContent && previewTray) {
          previewContent.innerHTML = `
            <div class="chat-preview-media">
              <img src="${activePreviewUrl}" alt="Preview Foto" class="chat-preview-thumb">
              <div class="chat-preview-info">
                <b>${escapeHtml(file.name)}</b>
                <small>${formatBytes(file.size)} · Siap dikirim</small>
              </div>
            </div>
          `;
          previewTray.hidden = false;
        }
        messageInput?.focus();
      });

      // File / Document picker
      btnAttachDoc?.addEventListener('click', () => {
        docInput?.click();
      });

      docInput?.addEventListener('change', () => {
        const file = docInput.files?.[0];
        if (!file) return;
        if (photoInput) photoInput.value = '';
        if (voiceInput) voiceInput.value = '';
        if (activePreviewUrl) URL.revokeObjectURL(activePreviewUrl);
        activePreviewUrl = null;

        if (previewContent && previewTray) {
          previewContent.innerHTML = `
            <div class="chat-preview-media">
              <div class="chat-preview-file-icon"><i class="fa-solid fa-file-lines"></i></div>
              <div class="chat-preview-info">
                <b>${escapeHtml(file.name)}</b>
                <small>${formatBytes(file.size)} · Siap dikirim</small>
              </div>
            </div>
          `;
          previewTray.hidden = false;
        }
        messageInput?.focus();
      });

      // Voice Note Recording
      let mediaRecorder = null;
      let audioChunks = [];
      let recordInterval = null;
      let recordStart = 0;
      let recordDurationSec = 0;
      let mediaStream = null;

      const stopMediaStream = () => {
        if (mediaStream) {
          mediaStream.getTracks().forEach(track => track.stop());
          mediaStream = null;
        }
      };

      const stopRecordingTimer = () => {
        if (recordInterval) {
          clearInterval(recordInterval);
          recordInterval = null;
        }
      };

      const cancelRecording = () => {
        stopRecordingTimer();
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
          mediaRecorder.onstop = null;
          mediaRecorder.stop();
        }
        stopMediaStream();
        audioChunks = [];
        if (recordingBar) recordingBar.hidden = true;
        if (inputRow) inputRow.hidden = false;
      };

      btnCancelRecord?.addEventListener('click', cancelRecording);

      btnStartRecord?.addEventListener('click', async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          alert('Perangkat atau browser ini tidak mendukung fitur rekaman audio.');
          return;
        }

        try {
          mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch {
          alert('Izin mikrofon diperlukan untuk merekam voice note.');
          return;
        }

        audioChunks = [];
        recordDurationSec = 0;
        recordStart = Date.now();
        if (recordingTimer) recordingTimer.textContent = '00:00';

        const mimeTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/ogg', 'audio/mp4'];
        let chosenMime = '';
        for (const type of mimeTypes) {
          if (MediaRecorder.isTypeSupported(type)) {
            chosenMime = type;
            break;
          }
        }

        try {
          mediaRecorder = chosenMime ? new MediaRecorder(mediaStream, { mimeType: chosenMime }) : new MediaRecorder(mediaStream);
        } catch {
          mediaRecorder = new MediaRecorder(mediaStream);
        }

        mediaRecorder.ondataavailable = e => {
          if (e.data && e.data.size > 0) audioChunks.push(e.data);
        };

        if (inputRow) inputRow.hidden = true;
        if (recordingBar) recordingBar.hidden = false;

        recordInterval = setInterval(() => {
          recordDurationSec = Math.floor((Date.now() - recordStart) / 1000);
          const m = String(Math.floor(recordDurationSec / 60)).padStart(2, '0');
          const s = String(recordDurationSec % 60).padStart(2, '0');
          if (recordingTimer) recordingTimer.textContent = `${m}:${s}`;
        }, 500);

        mediaRecorder.start(250);
      });

      btnStopRecord?.addEventListener('click', () => {
        if (!mediaRecorder || mediaRecorder.state === 'inactive') return;
        stopRecordingTimer();

        mediaRecorder.onstop = () => {
          stopMediaStream();
          const finalDuration = Math.max(1, recordDurationSec);
          const mime = mediaRecorder.mimeType || 'audio/webm';
          const ext = mime.includes('ogg') ? 'ogg' : 'webm';
          const audioBlob = new Blob(audioChunks, { type: mime });

          if (photoInput) photoInput.value = '';
          if (docInput) docInput.value = '';
          if (voiceDurationInput) voiceDurationInput.value = String(finalDuration);

          if (voiceInput) {
            const audioFile = new File([audioBlob], `voicenote_${Date.now()}.${ext}`, { type: mime });
            try {
              const dt = new DataTransfer();
              dt.items.add(audioFile);
              voiceInput.files = dt.files;
            } catch {
              // fallback if DataTransfer not supported
            }
          }

          if (activePreviewUrl) URL.revokeObjectURL(activePreviewUrl);
          activePreviewUrl = URL.createObjectURL(audioBlob);

          if (previewContent && previewTray) {
            previewContent.innerHTML = `
              <div class="chat-preview-media chat-preview-audio-wrap">
                <div class="chat-audio-bubble is-preview" data-vn-player data-duration="${finalDuration}" style="width:100%;box-shadow:none;border:none;padding:2px 0;">
                  <div class="chat-audio-top">
                    <span class="chat-audio-badge"><i class="fa-solid fa-microphone-lines"></i> Preview Voice Note</span>
                    <small class="chat-audio-time" data-vn-time>${formatDuration(finalDuration)}</small>
                  </div>
                  <div class="chat-audio-controls">
                    <button type="button" class="chat-vn-play-btn" data-vn-toggle aria-label="Putar Voice Note" title="Putar">
                      <i class="fa-solid fa-play"></i>
                    </button>
                    <div class="chat-vn-slider-wrap" data-vn-progress-wrap title="Geser posisi pemutaran">
                      <div class="chat-vn-slider-fill" data-vn-progress style="width:0%;"></div>
                    </div>
                    <audio preload="metadata" src="${activePreviewUrl}" class="chat-vn-audio"></audio>
                  </div>
                </div>
              </div>
            `;
            initAllVnPlayers(previewContent);
            previewTray.hidden = false;
          }

          if (recordingBar) recordingBar.hidden = true;
          if (inputRow) inputRow.hidden = false;
          messageInput?.focus();
        };

        mediaRecorder.stop();
      });

      chatFeed.addEventListener('click', async event => {
        const replyButton = event.target.closest('.community-chat-reply');
        if (replyButton && replyInput && replying && replyingName) {
          replyInput.value = replyButton.dataset.replyId;
          replyingName.textContent = replyButton.dataset.replyName;
          replying.hidden = false;
          messageInput?.focus();
          return;
        }

        const deleteButton = event.target.closest('.community-chat-delete');
        if (deleteButton) {
          const messageId = deleteButton.dataset.deleteId;
          if (!messageId) return;
          const confirmed = await window.ykConfirm({
            title: 'Hapus Pesan',
            message: 'Apakah kamu yakin ingin menghapus pesan ini secara permanen?',
            type: 'danger',
            confirmText: 'Ya, Hapus'
          });
          if (!confirmed) return;

          deleteButton.disabled = true;
          const csrfToken = chatForm?.querySelector('input[name="csrf"]')?.value || '';
          const formData = new FormData();
          formData.append('csrf', csrfToken);
          formData.append('action', 'delete_message');
          formData.append('message_id', messageId);
          formData.append('is_ajax', '1');

          try {
            const res = await fetch(window.location.href, { method: 'POST', body: formData });
            if (res.ok) {
              const article = deleteButton.closest('.community-chat-message');
              if (article) {
                article.style.transition = 'all 0.25s ease';
                article.style.opacity = '0';
                article.style.transform = 'scale(0.92)';
                setTimeout(() => article.remove(), 250);
              }
            } else {
              alert('Gagal menghapus pesan.');
            }
          } catch {
            alert('Terjadi kesalahan saat menghapus pesan.');
          } finally {
            deleteButton.disabled = false;
          }
        }
      });
      chatForm?.querySelector('[data-cancel-reply]')?.addEventListener('click', clearReply);

      // AJAX form submission
      chatForm?.addEventListener('submit', async event => {
        const hasText = messageInput && messageInput.value.trim().length > 0;
        const hasPhoto = photoInput && photoInput.files && photoInput.files.length > 0;
        const hasDoc = docInput && docInput.files && docInput.files.length > 0;
        const hasVoice = voiceInput && voiceInput.files && voiceInput.files.length > 0;

        if (!hasText && !hasPhoto && !hasDoc && !hasVoice) {
          event.preventDefault();
          alert('Silakan tulis pesan, kirim foto, file, atau rekam voice note terlebih dahulu.');
          return;
        }

        const submitBtn = chatForm.querySelector('#btn-submit-chat');
        if (window.FormData && window.fetch) {
          event.preventDefault();
          if (submitBtn) submitBtn.disabled = true;

          const formData = new FormData(chatForm);
          formData.append('is_ajax', '1');

          try {
            const response = await fetch(window.location.href, {
              method: 'POST',
              body: formData
            });

            if (response.ok) {
              if (messageInput) messageInput.value = '';
              clearReply();
              clearAttachments();
              await refreshChat();
              chatFeed.scrollTop = chatFeed.scrollHeight;
            } else {
              chatForm.submit();
            }
          } catch {
            chatForm.submit();
          } finally {
            if (submitBtn) submitBtn.disabled = false;
          }
        }
      });

      function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m]);
      }

      const refreshChat = async () => {
        if (document.hidden) return;
        try {
          const response = await fetch(feedUrl, {
            headers: { Accept: 'application/json' },
            cache: 'no-store'
          });
          if (!response.ok) return;
          const data = await response.json();
          const messages = data.messages;
          if (!Array.isArray(messages)) return;
          const newestId = messages.length ? Number(messages[messages.length - 1].id) : 0;
          if (newestId <= lastMessageId) return;

          const shouldStickToBottom = chatFeed.scrollHeight - chatFeed.scrollTop - chatFeed.clientHeight < 48;
          const fragment = document.createDocumentFragment();
          messages.forEach(message => {
            const article = document.createElement('article');
            article.className = 'community-chat-message';
            if (Number(message.user_id) === currentUserId) article.classList.add('is-mine');
            article.dataset.messageId = String(message.id);

            const meta = document.createElement('div');
            meta.className = 'community-chat-meta';
            const nameLink = document.createElement('a');
            nameLink.href = Number(message.user_id) === currentUserId ? 'profile.php' : `user.php?id=${message.user_id}`;
            nameLink.style.textDecoration = 'none';
            nameLink.style.color = 'inherit';
            const name = document.createElement('b');
            name.textContent = message.name;
            nameLink.append(name);
            meta.append(nameLink);

            if (message.role === 'admin') {
              const badge = document.createElement('span');
              badge.className = 'pill';
              badge.style.fontSize = '9px';
              badge.style.padding = '2px 7px';
              badge.style.background = '#eef2ff';
              badge.style.color = '#4f46e5';
              badge.style.border = '1px solid #c7d2fe';
              badge.style.fontWeight = '700';
              badge.textContent = 'Admin';
              meta.append(badge);
            }

            const time = document.createElement('time');
            time.textContent = message.time_label;
            meta.append(time);
            article.append(meta);

            if (message.parent_message_id) {
              const context = document.createElement('div');
              context.className = 'community-chat-reply-context';
              const contextName = document.createElement('b');
              contextName.textContent = `Balas ${message.parent_name}`;
              const contextMessage = document.createElement('span');
              contextMessage.textContent = message.parent_message;
              context.append(contextName, contextMessage);
              article.append(context);
            }

            // Render attachments
            if (message.attachment_type && message.attachment_full_url) {
              const attWrap = document.createElement('div');
              attWrap.className = 'community-chat-attachment';

              if (message.attachment_type === 'image') {
                attWrap.classList.add('chat-attachment-image');
                const a = document.createElement('a');
                a.href = message.attachment_full_url;
                a.target = '_blank';
                a.rel = 'noopener';
                a.title = 'Buka foto ukuran penuh';
                const img = document.createElement('img');
                img.src = message.attachment_full_url;
                img.alt = `Foto dari ${message.name}`;
                img.loading = 'lazy';
                a.append(img);
                attWrap.append(a);
              } else if (message.attachment_type === 'audio') {
                attWrap.classList.add('chat-attachment-audio');
                const durationLabel = message.attachment_duration_label || '0:00';
                const durationSec = parseInt(message.attachment_duration, 10) || 0;
                attWrap.innerHTML = `
                  <div class="chat-audio-bubble" data-vn-player data-duration="${durationSec}">
                    <div class="chat-audio-top">
                      <span class="chat-audio-badge"><i class="fa-solid fa-microphone-lines"></i> Voice Note</span>
                      <small class="chat-audio-time" data-vn-time>${escapeHtml(durationLabel)}</small>
                    </div>
                    <div class="chat-audio-controls">
                      <button type="button" class="chat-vn-play-btn" data-vn-toggle aria-label="Putar Voice Note" title="Putar">
                        <i class="fa-solid fa-play"></i>
                      </button>
                      <div class="chat-vn-slider-wrap" data-vn-progress-wrap title="Geser posisi pemutaran">
                        <div class="chat-vn-slider-fill" data-vn-progress style="width:0%;"></div>
                      </div>
                      <audio preload="metadata" src="${escapeHtml(message.attachment_full_url)}" class="chat-vn-audio"></audio>
                    </div>
                  </div>
                `;
              } else if (message.attachment_type === 'file') {
                attWrap.classList.add('chat-attachment-file');
                const card = document.createElement('a');
                card.className = 'chat-file-card';
                card.href = message.attachment_full_url;
                card.target = '_blank';
                card.rel = 'noopener';
                card.download = message.attachment_name || 'dokumen';
                card.innerHTML = `
                  <div class="chat-file-icon"><i class="fa-solid fa-file-lines"></i></div>
                  <div class="chat-file-info">
                    <b class="chat-file-name">${escapeHtml(message.attachment_name || 'Dokumen')}</b>
                    <small class="chat-file-meta">${message.attachment_size_label || ''} · Klik untuk unduh</small>
                  </div>
                  <div class="chat-file-action"><i class="fa-solid fa-circle-arrow-down"></i></div>
                `;
                attWrap.append(card);
              }
              article.append(attWrap);
            }

            if (message.message) {
              const body = document.createElement('p');
              body.textContent = message.message;
              article.append(body);
            }

            const actionsWrap = document.createElement('div');
            actionsWrap.className = 'community-chat-actions';

            const replySnippet = message.message || (message.attachment_type === 'image' ? '[Foto]' : (message.attachment_type === 'audio' ? '[Voice Note]' : '[Dokumen]'));
            const replyButton = document.createElement('button');
            replyButton.type = 'button';
            replyButton.className = 'community-chat-reply';
            replyButton.dataset.replyId = message.id;
            replyButton.dataset.replyName = message.name;
            replyButton.dataset.replyMessage = replySnippet;
            replyButton.innerHTML = '<i class="fa-solid fa-reply"></i> Balas';
            actionsWrap.append(replyButton);

            if (message.can_delete) {
              const deleteButton = document.createElement('button');
              deleteButton.type = 'button';
              deleteButton.className = 'community-chat-delete';
              deleteButton.dataset.deleteId = message.id;
              deleteButton.title = 'Hapus pesan ini';
              deleteButton.innerHTML = '<i class="fa-regular fa-trash-can"></i> Hapus';
              actionsWrap.append(deleteButton);
            }

            if (message.is_admin_viewer && Number(message.user_id) !== currentUserId) {
              const banForm = document.createElement('form');
              banForm.method = 'post';
              banForm.style.display = 'inline';
              const csrfInput = document.createElement('input');
              csrfInput.type = 'hidden';
              csrfInput.name = 'csrf';
              csrfInput.value = message.csrf_token || '';
              const actionInput = document.createElement('input');
              actionInput.type = 'hidden';
              actionInput.name = 'action';
              actionInput.value = message.is_chat_banned ? 'unban_chat' : 'ban_chat';
              const targetInput = document.createElement('input');
              targetInput.type = 'hidden';
              targetInput.name = 'target_user_id';
              targetInput.value = message.user_id;

              const banBtn = document.createElement('button');
              banBtn.type = 'submit';
              if (message.is_chat_banned) {
                banBtn.title = 'Buka larangan chat untuk peserta ini';
                banBtn.style.cssText = 'background:#ecfdf5;color:#059669;border:1px solid #a7f3d0;font-size:11px;padding:3px 9px;border-radius:6px;cursor:pointer;font-weight:600;';
                banBtn.innerHTML = '<i class="fa-solid fa-lock-open"></i> Buka ban chat';
              } else {
                banBtn.title = 'Batasi peserta ini dari chat komunitas';
                banBtn.style.cssText = 'background:#fef2f2;color:#dc2626;border:1px solid #fecaca;font-size:11px;padding:3px 9px;border-radius:6px;cursor:pointer;font-weight:600;';
                banBtn.innerHTML = '<i class="fa-solid fa-ban"></i> Ban chat';
                banForm.dataset.ykConfirm = 'Batasi peserta ini dari chat komunitas?';
                banForm.dataset.ykTitle = 'Batasi Peserta Chat';
                banForm.dataset.ykType = 'danger';
                banForm.dataset.ykOk = 'Ya, Batasi';
              }

              banForm.append(csrfInput, actionInput, targetInput, banBtn);
              actionsWrap.append(banForm);
            }

            article.append(actionsWrap);
            fragment.append(article);
          });

          chatFeed.replaceChildren(fragment);
          initAllVnPlayers(chatFeed);
          lastMessageId = newestId;
          if (shouldStickToBottom) chatFeed.scrollTop = chatFeed.scrollHeight;
        } catch {
          return;
        }
      };

      window.setInterval(refreshChat, 4000);
    }
  });

  document.addEventListener('click', event => {
    // Custom Voice Note Play/Pause Toggle
    const vnToggleBtn = event.target.closest('[data-vn-toggle]');
    if (vnToggleBtn) {
      event.preventDefault();
      event.stopPropagation();
      const player = vnToggleBtn.closest('[data-vn-player]');
      if (!player) return;
      const audio = player.querySelector('audio');
      if (!audio) return;

      setupVnAudioEvents(player, audio);

      if (audio.paused) {
        if (currentPlayingVnAudio && currentPlayingVnAudio !== audio) {
          try { currentPlayingVnAudio.pause(); } catch { }
        }
        currentPlayingVnAudio = audio;
        player.classList.add('is-playing');
        vnToggleBtn.innerHTML = '<i class="fa-solid fa-pause"></i>';
        vnToggleBtn.setAttribute('title', 'Jeda');
        vnToggleBtn.setAttribute('aria-label', 'Jeda Voice Note');
        audio.play().catch(() => {
          player.classList.remove('is-playing');
          vnToggleBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
          vnToggleBtn.setAttribute('title', 'Putar');
          vnToggleBtn.setAttribute('aria-label', 'Putar Voice Note');
        });
      } else {
        audio.pause();
      }
      return;
    }

    // Custom Voice Note Progress Bar Scrubber
    const vnTrackWrap = event.target.closest('[data-vn-progress-wrap]');
    if (vnTrackWrap) {
      event.preventDefault();
      const player = vnTrackWrap.closest('[data-vn-player]');
      if (!player) return;
      const audio = player.querySelector('audio');
      if (!audio) return;

      setupVnAudioEvents(player, audio);

      const rect = vnTrackWrap.getBoundingClientRect();
      const clickX = event.clientX - rect.left;
      const ratio = Math.max(0, Math.min(1, clickX / rect.width));

      const total = (audio.duration && isFinite(audio.duration) && audio.duration > 0)
        ? audio.duration
        : (parseFloat(player.dataset.duration) || 0);

      if (total > 0) {
        audio.currentTime = ratio * total;
        const fill = player.querySelector('[data-vn-progress]');
        if (fill) fill.style.width = `${ratio * 100}%`;
      }
      return;
    }

    const themeToggle = event.target.closest('[data-theme-toggle]');
    if (themeToggle) {
      event.preventDefault();
      setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark', true);
    }

    const placeholder = event.target.closest('[data-placeholder-menu]');
    if (placeholder) {
      placeholder.classList.add('is-notice');
      placeholder.setAttribute('aria-label', 'Menu lainnya akan segera hadir');
      window.setTimeout(() => placeholder.classList.remove('is-notice'), 1600);
    }

    if (event.target.classList.contains('modal')) closeAllModals();
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeAllModals();
  });

  window.togglePass = id => {
    const input = document.getElementById(id);
    if (!input || !['password', 'text'].includes(input.type)) return;
    input.type = input.type === 'password' ? 'text' : 'password';
  };

  window.openModal = id => {
    const modal = document.getElementById(id);
    if (!modal) return;
    if (modal.parentElement !== document.body) {
      document.body.appendChild(modal);
    }
    const card = modal.querySelector('.modal-card');
    if (card) card.scrollTop = 0;
    modal.classList.add('open');
    document.body.classList.add('modal-lock');
    document.documentElement.classList.add('modal-lock');
  };

  window.closeModal = id => {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('open');
    if (!document.querySelector('.modal.open')) {
      document.body.classList.remove('modal-lock');
      document.documentElement.classList.remove('modal-lock');
    }
  };

  document.addEventListener('click', e => {
    if (e.target && e.target.classList && e.target.classList.contains('modal') && e.target.classList.contains('open')) {
      window.closeModal(e.target.id);
    }
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      const openModal = document.querySelector('.modal.open');
      if (openModal) {
        window.closeModal(openModal.id);
      }
    }
  });

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.modal').forEach(modal => {
      if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
      }
    });
  });

  window.filterCards = (category, button) => {
    const cards = document.querySelectorAll('#materialGrid .material-card');
    if (!cards.length) return;
    document.querySelectorAll('.category-chip').forEach(chip => chip.classList.remove('selected'));
    if (button) button.classList.add('selected');
    cards.forEach(card => {
      card.hidden = category !== 'all' && card.dataset.cat !== category;
    });
  };
})();

// Mobile navigation drawer for signed-in pages.
document.addEventListener('DOMContentLoaded', function () {
  const shell = document.querySelector('.shell');
  const sidebar = document.querySelector('.sidebar');
  if (!shell || !sidebar) return;
  const existingTopbar = document.querySelector('.topbar');
  if (existingTopbar && !document.querySelector('[data-mobile-sidebar]')) {
    const btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'mobile-nav-toggle';
    btn.dataset.mobileSidebar = '1';
    btn.setAttribute('aria-label', 'Buka navigasi');
    btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = '<i class="fa-solid fa-bars" aria-hidden="true"></i><span>Menu</span>';
    const backdrop = document.createElement('button');
    backdrop.type = 'button';
    backdrop.className = 'mobile-nav-backdrop';
    backdrop.setAttribute('aria-label', 'Tutup navigasi');
    backdrop.hidden = true;
    document.body.appendChild(btn);
    document.body.appendChild(backdrop);
    const closeMenu = () => {
      sidebar.classList.remove('is-open');
      backdrop.hidden = true;
      btn.setAttribute('aria-expanded', 'false');
      btn.setAttribute('aria-label', 'Buka navigasi');
      document.body.classList.remove('mobile-nav-open');
    };
    const toggleMenu = () => {
      const open = !sidebar.classList.contains('is-open');
      sidebar.classList.toggle('is-open', open);
      backdrop.hidden = !open;
      btn.setAttribute('aria-expanded', String(open));
      btn.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
      document.body.classList.toggle('mobile-nav-open', open);
    };
    btn.addEventListener('click', toggleMenu);
    backdrop.addEventListener('click', closeMenu);
    sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') closeMenu();
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 800) closeMenu();
    });
  }
});

// ===== Smooth Page Transition & Top Progress Bar =====
document.addEventListener('DOMContentLoaded', () => {
  let progressBar = document.getElementById('yk-page-progress');
  if (!progressBar) {
    progressBar = document.createElement('div');
    progressBar.id = 'yk-page-progress';
    document.body.prepend(progressBar);
  }

  // Flash complete bar on initial load
  progressBar.style.width = '100%';
  setTimeout(() => {
    progressBar.style.opacity = '0';
    setTimeout(() => {
      progressBar.style.width = '0%';
      progressBar.style.opacity = '1';
    }, 280);
  }, 120);

  // Smooth exit transition on link clicks
  document.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!link) return;

    const href = link.getAttribute('href');
    if (
      !href ||
      href.startsWith('#') ||
      href.startsWith('javascript:') ||
      href.startsWith('mailto:') ||
      href.startsWith('tel:') ||
      link.target === '_blank' ||
      link.hasAttribute('download') ||
      event.ctrlKey ||
      event.metaKey ||
      event.shiftKey ||
      event.altKey
    ) {
      return;
    }

    // Skip confirm dialogs
    if (link.getAttribute('onclick')?.includes('confirm')) return;

    try {
      const targetUrl = new URL(link.href, window.location.href);
      if (targetUrl.origin !== window.location.origin) return;
      if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) return;

      const main = document.querySelector('.main-content, .public-main, .auth-page, .single-page');
      if (main) {
        progressBar.style.opacity = '1';
        progressBar.style.width = '70%';
        main.classList.add('page-is-leaving');
        event.preventDefault();
        setTimeout(() => {
          window.location.href = link.href;
        }, 200);
      }
    } catch {
      // Normal browser navigation on fallback
    }
  });

  window.addEventListener('pageshow', () => {
    const main = document.querySelector('.main-content, .public-main, .auth-page, .single-page');
    if (main) main.classList.remove('page-is-leaving');
    if (progressBar) {
      progressBar.style.width = '0%';
      progressBar.style.opacity = '0';
    }
  });
});

// ===== High-Performance Zero-Dependency Confetti Celebration Engine =====
(() => {
  let canvas = null;
  let ctx = null;
  let animationId = null;
  let particles = [];

  const CONFETTI_COLORS = [
    '#4f46e5', '#7c3aed', '#06b6d4', '#10b981',
    '#f59e0b', '#fbbf24', '#ec4899', '#f43f5e', '#3b82f6'
  ];

  function initCanvas() {
    if (!canvas) {
      canvas = document.createElement('canvas');
      canvas.id = 'yk-confetti-canvas';
      canvas.style.cssText = 'position:fixed;top:0;left:0;width:100vw;height:100vh;z-index:999999;pointer-events:none;';
      document.body.appendChild(canvas);
      ctx = canvas.getContext('2d');
      resize();
      window.addEventListener('resize', resize);
    }
  }

  function resize() {
    if (canvas && ctx) {
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;
    }
  }

  class ConfettiParticle {
    constructor(x, y, angle, speed, color) {
      this.x = x;
      this.y = y;
      const rad = (angle * Math.PI) / 180;
      this.vx = Math.cos(rad) * speed;
      this.vy = -Math.sin(rad) * speed;
      this.gravity = 0.38;
      this.drag = 0.98;
      this.wobble = Math.random() * 10;
      this.wobbleSpeed = 0.08 + Math.random() * 0.07;
      this.color = color;
      this.size = 7 + Math.random() * 6;
      this.alpha = 1;
      this.fade = 0.008 + Math.random() * 0.008;
      this.shape = Math.random() > 0.4 ? 'rect' : (Math.random() > 0.5 ? 'circle' : 'ribbon');
      this.rotation = Math.random() * 360;
      this.rotationSpeed = (Math.random() - 0.5) * 12;
    }

    update() {
      this.vx *= this.drag;
      this.vy *= this.drag;
      this.vy += this.gravity;
      this.x += this.vx;
      this.y += this.vy;
      this.wobble += this.wobbleSpeed;
      this.x += Math.sin(this.wobble) * 1.5;
      this.rotation += this.rotationSpeed;
      this.alpha -= this.fade;
      return this.alpha > 0 && this.y < window.innerHeight + 50;
    }

    draw(context) {
      context.save();
      context.translate(this.x, this.y);
      context.rotate((this.rotation * Math.PI) / 180);
      context.scale(Math.cos(this.wobble), 1);
      context.globalAlpha = Math.max(0, this.alpha);
      context.fillStyle = this.color;

      if (this.shape === 'circle') {
        context.beginPath();
        context.arc(0, 0, this.size * 0.5, 0, Math.PI * 2);
        context.fill();
      } else if (this.shape === 'ribbon') {
        context.fillRect(-this.size * 0.3, -this.size * 1.2, this.size * 0.6, this.size * 2.4);
      } else {
        context.fillRect(-this.size * 0.5, -this.size * 0.5, this.size, this.size);
      }
      context.restore();
    }
  }

  function loop() {
    if (!ctx || !canvas) return;
    ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);

    for (let i = particles.length - 1; i >= 0; i--) {
      const p = particles[i];
      if (p.update()) {
        p.draw(ctx);
      } else {
        particles.splice(i, 1);
      }
    }

    if (particles.length > 0) {
      animationId = requestAnimationFrame(loop);
    } else {
      cancelAnimationFrame(animationId);
      animationId = null;
      if (canvas && canvas.parentNode) {
        canvas.parentNode.removeChild(canvas);
        canvas = null;
        ctx = null;
      }
    }
  }

  window.launchConfetti = function (options = {}) {
    initCanvas();
    const count = options.count || 75;
    const originX = (options.origin?.x !== undefined ? options.origin.x : 0.5) * window.innerWidth;
    const originY = (options.origin?.y !== undefined ? options.origin.y : 0.65) * window.innerHeight;
    const spread = options.spread || 80;
    const baseAngle = options.angle !== undefined ? options.angle : 90;
    const baseSpeed = options.velocity || 32;

    for (let i = 0; i < count; i++) {
      const angle = baseAngle - spread / 2 + Math.random() * spread;
      const speed = baseSpeed * (0.6 + Math.random() * 0.8);
      const color = CONFETTI_COLORS[Math.floor(Math.random() * CONFETTI_COLORS.length)];
      particles.push(new ConfettiParticle(originX, originY, angle, speed, color));
    }

    if (!animationId) {
      loop();
    }
  };

  window.celebrateFireworks = function () {
    window.launchConfetti({ count: 55, origin: { x: 0.12, y: 0.85 }, angle: 60, spread: 60, velocity: 36 });
    window.launchConfetti({ count: 55, origin: { x: 0.88, y: 0.85 }, angle: 120, spread: 60, velocity: 36 });

    setTimeout(() => {
      window.launchConfetti({ count: 80, origin: { x: 0.5, y: 0.5 }, angle: 90, spread: 120, velocity: 28 });
    }, 320);

    setTimeout(() => {
      window.launchConfetti({ count: 40, origin: { x: 0.25, y: 0.75 }, angle: 75, spread: 50, velocity: 30 });
      window.launchConfetti({ count: 40, origin: { x: 0.75, y: 0.75 }, angle: 105, spread: 50, velocity: 30 });
    }, 650);
  };

  document.addEventListener('click', e => {
    if (e.target.closest('[data-confetti]')) {
      window.celebrateFireworks();
    }
  });

  /* ==============================================================
     YOUTHKRA MODERN ANIMATED CONFIRMATION DIALOG ENGINE (ykConfirm)
     ============================================================== */
  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function createRipple(e, btn) {
    const rect = btn.getBoundingClientRect();
    const circle = document.createElement('span');
    const d = Math.max(rect.width, rect.height);
    circle.style.width = circle.style.height = `${d}px`;
    circle.style.left = `${(e.clientX || rect.left + rect.width / 2) - rect.left - d / 2}px`;
    circle.style.top = `${(e.clientY || rect.top + rect.height / 2) - rect.top - d / 2}px`;
    circle.className = 'yk-ripple';
    const old = btn.querySelector('.yk-ripple');
    if (old) old.remove();
    btn.appendChild(circle);
  }

  window.ykConfirm = function (options = {}) {
    if (typeof options === 'string') {
      options = { message: options };
    }

    const title = options.title || 'Konfirmasi';
    const message = options.message || 'Apakah kamu yakin ingin melanjutkan tindakan ini?';

    // Auto-detect tipe jika tidak dispesifikasikan
    let type = options.type;
    if (!type) {
      const combined = (title + ' ' + message).toLowerCase();
      if (/keluar|logout/i.test(combined)) {
        type = 'logout';
      } else if (/hapus|delete|permanen|nonaktifkan|ban|batasi/i.test(combined)) {
        type = 'danger';
      } else if (/batal|cancel/i.test(combined)) {
        type = 'warning';
      } else if (/setuju|terima|selesai|approve/i.test(combined)) {
        type = 'success';
      } else {
        type = 'question';
      }
    }

    let defaultIcon = 'fa-circle-question';
    if (type === 'logout') defaultIcon = 'fa-arrow-right-from-bracket';
    else if (type === 'danger') defaultIcon = 'fa-triangle-exclamation';
    else if (type === 'warning') defaultIcon = 'fa-circle-exclamation';
    else if (type === 'success') defaultIcon = 'fa-circle-check';

    const icon = options.icon || defaultIcon;

    let defaultConfirmText = 'Ya, Lanjutkan';
    if (type === 'logout') defaultConfirmText = 'Ya, Keluar';
    else if (type === 'danger') defaultConfirmText = 'Ya, Hapus';
    else if (type === 'warning') defaultConfirmText = 'Ya, Batalkan';
    else if (type === 'success') defaultConfirmText = 'Ya, Setujui';

    const confirmText = options.confirmText || defaultConfirmText;
    const cancelText = options.cancelText || 'Batal';

    return new Promise(resolve => {
      // Hapus dialog yang mungkin masih aktif sebelumnya
      document.querySelectorAll('.yk-dialog-backdrop').forEach(el => el.remove());

      const backdrop = document.createElement('div');
      backdrop.className = 'yk-dialog-backdrop';
      backdrop.setAttribute('role', 'dialog');
      backdrop.setAttribute('aria-modal', 'true');

      backdrop.innerHTML = `
        <div class="yk-dialog-card yk-dialog-${type}">
          <div class="yk-dialog-icon-wrap">
            <div class="yk-dialog-icon-pulse"></div>
            <div class="yk-dialog-icon">
              <i class="fa-solid ${icon}"></i>
            </div>
          </div>
          <h3 class="yk-dialog-title">${escapeHtml(title)}</h3>
          <p class="yk-dialog-message">${escapeHtml(message)}</p>
          <div class="yk-dialog-actions">
            <button type="button" class="yk-dialog-btn yk-dialog-btn-cancel">${escapeHtml(cancelText)}</button>
            <button type="button" class="yk-dialog-btn yk-dialog-btn-confirm yk-btn-${type}">${escapeHtml(confirmText)}</button>
          </div>
        </div>
      `;

      document.body.appendChild(backdrop);
      document.body.classList.add('modal-lock');

      const cancelBtn = backdrop.querySelector('.yk-dialog-btn-cancel');
      const confirmBtn = backdrop.querySelector('.yk-dialog-btn-confirm');

      let isClosed = false;
      const closeDialog = result => {
        if (isClosed) return;
        isClosed = true;
        document.removeEventListener('keydown', handleKeyDown);
        backdrop.classList.add('yk-closing');
        setTimeout(() => {
          backdrop.remove();
          if (!document.querySelector('.yk-dialog-backdrop, .modal.open')) {
            document.body.classList.remove('modal-lock');
          }
          resolve(result);
        }, 190);
      };

      const handleKeyDown = e => {
        if (e.key === 'Escape') {
          e.preventDefault();
          closeDialog(false);
        } else if (e.key === 'Enter') {
          e.preventDefault();
          confirmBtn.click();
        }
      };
      document.addEventListener('keydown', handleKeyDown);

      cancelBtn.addEventListener('click', e => {
        createRipple(e, cancelBtn);
        closeDialog(false);
      });

      confirmBtn.addEventListener('click', e => {
        createRipple(e, confirmBtn);
        confirmBtn.style.pointerEvents = 'none';
        cancelBtn.style.pointerEvents = 'none';
        confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
        setTimeout(() => {
          closeDialog(true);
        }, 160);
      });

      backdrop.addEventListener('click', e => {
        if (e.target === backdrop) {
          closeDialog(false);
        }
      });

      setTimeout(() => {
        confirmBtn.focus();
      }, 50);
    });
  };

  // Intercept semua klik tombol/link logout atau data-yk-confirm
  document.addEventListener('click', async e => {
    // 1. Intercept link logout
    const logoutLink = e.target.closest('a[href*="logout.php"]');
    if (logoutLink) {
      if (logoutLink._ykConfirmed) {
        logoutLink._ykConfirmed = false;
        return;
      }
      e.preventDefault();
      e.stopPropagation();

      const confirmed = await window.ykConfirm({
        title: 'Konfirmasi Keluar',
        message: 'Apakah kamu yakin ingin keluar dari akunmu? Kamu perlu login kembali untuk mengakses Youthkra.',
        type: 'logout',
        icon: 'fa-arrow-right-from-bracket',
        confirmText: 'Ya, Keluar',
        cancelText: 'Batal'
      });

      if (confirmed) {
        logoutLink._ykConfirmed = true;
        window.location.href = logoutLink.href;
      }
      return;
    }

    // 2. Intercept elemen dengan data-yk-confirm
    const confirmEl = e.target.closest('[data-yk-confirm]');
    if (confirmEl && confirmEl.tagName !== 'FORM') {
      if (confirmEl._ykConfirmed) {
        confirmEl._ykConfirmed = false;
        return;
      }
      e.preventDefault();
      e.stopPropagation();

      const message = confirmEl.dataset.ykConfirm;
      const title = confirmEl.dataset.ykTitle || 'Konfirmasi';
      const type = confirmEl.dataset.ykType;
      const ok = confirmEl.dataset.ykOk;
      const cancel = confirmEl.dataset.ykCancel;

      const confirmed = await window.ykConfirm({
        title,
        message,
        type,
        confirmText: ok,
        cancelText: cancel
      });

      if (confirmed) {
        confirmEl._ykConfirmed = true;
        if (confirmEl.tagName === 'A') {
          window.location.href = confirmEl.href;
        } else if (confirmEl.type === 'submit' && confirmEl.form) {
          confirmEl.form.submit();
        } else {
          confirmEl.click();
        }
      }
      return;
    }
  }, true);

  // Intercept submit form dengan data-yk-confirm
  document.addEventListener('submit', async e => {
    const form = e.target;
    if (!form || !form.dataset || !form.dataset.ykConfirm) return;
    if (form._ykConfirmed) {
      form._ykConfirmed = false;
      return;
    }
    e.preventDefault();
    e.stopPropagation();

    const message = form.dataset.ykConfirm;
    const title = form.dataset.ykTitle || 'Konfirmasi';
    const type = form.dataset.ykType;
    const ok = form.dataset.ykOk;
    const cancel = form.dataset.ykCancel;

    const confirmed = await window.ykConfirm({
      title,
      message,
      type,
      confirmText: ok,
      cancelText: cancel
    });

    if (confirmed) {
      form._ykConfirmed = true;
      form.submit();
    }
  }, true);

  // Otomatis upgrade atribut confirm() legacy di seluruh halaman
  function upgradeLegacyConfirms(rootEl = document) {
    rootEl.querySelectorAll('form[onsubmit*="confirm("]').forEach(form => {
      const raw = form.getAttribute('onsubmit') || '';
      const match = raw.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/i);
      if (match) {
        form.dataset.ykConfirm = match[2];
        form.removeAttribute('onsubmit');
      }
    });

    rootEl.querySelectorAll('a[onclick*="confirm("], button[onclick*="confirm("]').forEach(btn => {
      const raw = btn.getAttribute('onclick') || '';
      const match = raw.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/i);
      if (match) {
        btn.dataset.ykConfirm = match[2];
        btn.removeAttribute('onclick');
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => upgradeLegacyConfirms());
  } else {
    upgradeLegacyConfirms();
  }

  // Observer untuk elemen yang dimuat secara dinamis
  if (window.MutationObserver) {
    const observer = new MutationObserver(mutations => {
      for (const m of mutations) {
        if (m.addedNodes.length > 0) {
          m.addedNodes.forEach(node => {
            if (node.nodeType === 1) upgradeLegacyConfirms(node);
          });
        }
      }
    });
    observer.observe(document.body, { childList: true, subtree: true });
  }
})();



