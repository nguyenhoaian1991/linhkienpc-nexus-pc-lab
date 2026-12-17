/**
 * LINHKIENPC Core & AI Extensions — Trình điều khiển Frontend Chatbot AI (Vanilla JS).
 *
 * Chức năng:
 * - Đóng/mở khung chat mượt mà, hỗ trợ phím Escape và tránh đè thanh Build PC trên Mobile.
 * - Hiển thị các nút gợi ý câu hỏi nhanh cho khách.
 * - Gửi câu hỏi tới REST API POST /wp-json/linhkienpc/v1/chat kèm X-WP-Nonce.
 * - Định dạng an toàn (chống XSS) cho chữ in đậm (**...**) và liên kết sản phẩm trong phản hồi.
 */
(function () {
	'use strict';

	var config = window.LKP_AI_CHAT_CONFIG || {};
	var root = document.getElementById('lkp-ai-chat-root');
	var toggleBtn = document.getElementById('lkp-ai-toggle');
	var panel = document.getElementById('lkp-ai-panel');
	var closeBtn = document.getElementById('lkp-ai-close');
	var resetBtn = document.getElementById('lkp-ai-reset');
	var messagesEl = document.getElementById('lkp-ai-messages');
	var suggestionsEl = document.getElementById('lkp-ai-suggestions');
	var formEl = document.getElementById('lkp-ai-form');
	var inputEl = document.getElementById('lkp-ai-input');
	var sendBtn = document.getElementById('lkp-ai-send');

	if (!root || !toggleBtn || !panel || !messagesEl || !formEl || !inputEl || !sendBtn) {
		return;
	}

	var isOpen = false;
	var isSending = false;
	var history = [];

	/**
	 * Dịch vị trí nút chat lên trên nếu trang /build-pc/ đang có thanh cố định ở đáy Mobile.
	 */
	if (document.getElementById('nexus-mobile-build-bar')) {
		root.classList.add('lkp-has-bottom-bar');
	}

	/**
	 * Chuyển chuỗi có [nhãn](url) hoặc URL trần thành cây DOM an toàn gắn vào node cha (không dùng innerHTML).
	 *
	 * @param {Node}   parent Node cha để gắn kết quả.
	 * @param {string} chunk  Đoạn văn bản cần xử lý liên kết.
	 */
	function appendSafeLinks(parent, chunk) {
		var linkRegex = /(\[[^\]]+\]\(https?:\/\/[^\s)]+\)|https?:\/\/[^\s<>"')]+)/g;
		var lastIdx = 0;
		var m;

		while ((m = linkRegex.exec(chunk)) !== null) {
			if (m.index > lastIdx) {
				parent.appendChild(document.createTextNode(chunk.slice(lastIdx, m.index)));
			}

			var tok = m[0];
			if (tok.charAt(0) === '[') {
				var parts = tok.match(/^\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)$/);
				if (parts) {
					var aTag = document.createElement('a');
					aTag.href = parts[2];
					aTag.target = '_blank';
					aTag.rel = 'noopener noreferrer';
					aTag.textContent = parts[1].replace(/\*\*/g, '');
					parent.appendChild(aTag);
				} else {
					parent.appendChild(document.createTextNode(tok));
				}
			} else {
				var cleanUrl = tok.replace(/[.,;:!?]+$/, '');
				var trailing = tok.slice(cleanUrl.length);
				var aRaw = document.createElement('a');
				aRaw.href = cleanUrl;
				aRaw.target = '_blank';
				aRaw.rel = 'noopener noreferrer';
				aRaw.textContent = cleanUrl;
				parent.appendChild(aRaw);
				if (trailing) {
					parent.appendChild(document.createTextNode(trailing));
				}
			}

			lastIdx = linkRegex.lastIndex;
		}

		if (lastIdx < chunk.length) {
			parent.appendChild(document.createTextNode(chunk.slice(lastIdx)));
		}
	}

	/**
	 * Chuyển chuỗi văn bản có **in đậm**, **[nhãn](url)**, [nhãn](url) hoặc URL trần thành cây DOM an toàn (không dùng innerHTML).
	 *
	 * @param {string} text Nội dung cần hiển thị.
	 * @return {DocumentFragment}
	 */
	function renderSafeFormattedText(text) {
		var frag = document.createDocumentFragment();
		var lines = String(text || '').split(/\r?\n/);
		var boldRegex = /(\*\*[^*]+\*\*)/g;

		lines.forEach(function (line, lineIdx) {
			if (lineIdx > 0) {
				frag.appendChild(document.createElement('br'));
			}

			var lastIndex = 0;
			var match;
			boldRegex.lastIndex = 0;

			while ((match = boldRegex.exec(line)) !== null) {
				if (match.index > lastIndex) {
					appendSafeLinks(frag, line.slice(lastIndex, match.index));
				}

				var strong = document.createElement('strong');
				appendSafeLinks(strong, match[0].slice(2, -2));
				frag.appendChild(strong);

				lastIndex = boldRegex.lastIndex;
			}

			if (lastIndex < line.length) {
				appendSafeLinks(frag, line.slice(lastIndex));
			}
		});

		return frag;
	}

	/**
	 * Cuộn khung tin nhắn xuống cuối cùng.
	 */
	function scrollToBottom() {
		messagesEl.scrollTop = messagesEl.scrollHeight;
	}

	/**
	 * Thêm một bong bóng tin nhắn (bot hoặc user) vào khung hội thoại.
	 *
	 * @param {'bot'|'user'} sender Người gửi.
	 * @param {string}       text   Nội dung tin nhắn.
	 * @return {HTMLElement}
	 */
	function appendMessage(sender, text) {
		var wrapper = document.createElement('div');
		wrapper.className = 'lkp-ai-msg lkp-ai-msg--' + (sender === 'user' ? 'user' : 'bot');

		var bubble = document.createElement('div');
		bubble.className = 'lkp-ai-bubble';
		bubble.appendChild(renderSafeFormattedText(text));

		wrapper.appendChild(bubble);
		messagesEl.appendChild(wrapper);
		scrollToBottom();
		return wrapper;
	}

	/**
	 * Thêm bong bóng hiệu ứng đang soạn phản hồi.
	 *
	 * @return {HTMLElement}
	 */
	function appendTypingIndicator() {
		var wrapper = document.createElement('div');
		wrapper.className = 'lkp-ai-msg lkp-ai-msg--bot';

		var bubble = document.createElement('div');
		bubble.className = 'lkp-ai-bubble';

		var dots = document.createElement('span');
		dots.className = 'lkp-ai-typing';
		dots.setAttribute('aria-label', 'Trợ lý AI đang trả lời');
		for (var i = 0; i < 3; i++) {
			dots.appendChild(document.createElement('span'));
		}

		bubble.appendChild(dots);
		wrapper.appendChild(bubble);
		messagesEl.appendChild(wrapper);
		scrollToBottom();
		return wrapper;
	}

	/**
	 * Bật hoặc khóa trạng thái gửi câu hỏi (tránh bấm gửi lặp nhiều lần).
	 *
	 * @param {boolean} busy Đang gửi hay không.
	 */
	function setBusy(busy) {
		isSending = busy;
		sendBtn.disabled = busy;
		inputEl.disabled = busy;
		var chips = suggestionsEl ? suggestionsEl.querySelectorAll('.lkp-ai-chip') : [];
		for (var i = 0; i < chips.length; i++) {
			chips[i].disabled = busy;
		}
	}

	/**
	 * Khởi tạo lời chào đầu tiên và danh sách nút gợi ý câu hỏi nhanh.
	 */
	function initConversation() {
		history = [];
		messagesEl.textContent = '';
		appendMessage(
			'bot',
			config.greeting || 'Xin chào! Tôi là Trợ lý AI LINHKIENPC. Tôi có thể giúp gì cho cấu hình PC của bạn?'
		);

		if (suggestionsEl) {
			suggestionsEl.textContent = '';
			var prompts = Array.isArray(config.quickPrompts) && config.quickPrompts.length
				? config.quickPrompts
				: [
					'Tư vấn PC Gaming 15 triệu',
					'PC chạy RTX 4070 giá bao nhiêu?',
					'Chính sách freeship & vệ sinh'
				];

			prompts.forEach(function (promptText) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'lkp-ai-chip';
				btn.textContent = promptText;
				btn.addEventListener('click', function () {
					if (!isSending) {
						sendQuestion(promptText);
					}
				});
				suggestionsEl.appendChild(btn);
			});
		}
	}

	/**
	 * Bật hoặc tắt khung hội thoại Chatbot AI.
	 *
	 * @param {boolean} nextState Trạng thái mở mới.
	 */
	function setOpen(nextState) {
		isOpen = Boolean(nextState);
		root.classList.toggle('is-open', isOpen);
		toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
		panel.setAttribute('aria-hidden', isOpen ? 'false' : 'true');

		if (isOpen) {
			if (messagesEl.children.length === 0) {
				initConversation();
			}
			setTimeout(function () {
				inputEl.focus();
			}, 120);
		}
	}

	/**
	 * Tự động lấy lại mã nonce mới không cache nếu người dùng đăng nhập bị LiteSpeed Cache lưu nonce cũ.
	 *
	 * @return {Promise<boolean>}
	 */
	function refreshNonce() {
		var sessUrl = config.sessionEndpoint || '/wp-json/linhkienpc/v1/session';
		return fetch(sessUrl, {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			headers: {
				'X-LKP-Client': 'web'
			}
		})
			.then(function (r) {
				return r.ok ? r.json() : null;
			})
			.then(function (data) {
				if (data && typeof data.nonce === 'string' && data.nonce) {
					config.nonce = data.nonce;
					return true;
				}
				return false;
			})
			.catch(function () {
				return false;
			});
	}

	/**
	 * Thực hiện yêu cầu POST tới endpoint Chatbot AI.
	 *
	 * @param {string} question Câu hỏi hiện tại.
	 * @return {Promise<{status:number, data:Object}>}
	 */
	function postChatRequest(question) {
		return fetch(config.endpoint || '/wp-json/linhkienpc/v1/chat', {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			headers: {
				'Content-Type': 'application/json',
				'X-LKP-Client': 'web',
				'X-LKP-Nonce': config.nonce || ''
			},
			body: JSON.stringify({
				message: question,
				history: history.slice(-4)
			})
		}).then(function (res) {
			return res.json().catch(function () {
				return { reply: 'Phản hồi từ máy chủ không đúng định dạng JSON.' };
			}).then(function (data) {
				return { status: res.status, data: data };
			});
		});
	}

	/**
	 * Gửi câu hỏi lên REST API /wp-json/linhkienpc/v1/chat và hiển thị câu trả lời.
	 *
	 * @param {string} rawText Câu hỏi của khách hàng.
	 */
	function sendQuestion(rawText) {
		var question = String(rawText || '').trim();
		if (!question || isSending) {
			return;
		}

		if (!isOpen) {
			setOpen(true);
		}

		appendMessage('user', question);
		inputEl.value = '';
		setBusy(true);

		var typingEl = appendTypingIndicator();

		postChatRequest(question)
			.then(function (result) {
				var errCode = result.data && result.data.code ? String(result.data.code) : '';
				if (
					result.status === 403 &&
					(errCode === 'lkp_stale_nonce' || errCode === 'lkp_invalid_nonce' || errCode === 'rest_cookie_invalid_nonce')
				) {
					return refreshNonce().then(function (refreshed) {
						return refreshed ? postChatRequest(question) : result;
					});
				}
				return result;
			})
			.then(function (result) {
				if (typingEl && typingEl.parentNode) {
					typingEl.parentNode.removeChild(typingEl);
				}

				var reply = '';
				if (result.data && typeof result.data.reply === 'string' && result.data.reply.trim() !== '') {
					reply = result.data.reply;
				} else if (result.data && typeof result.data.message === 'string' && result.data.message.trim() !== '') {
					reply = result.data.message;
				} else {
					reply = 'Xin lỗi, hệ thống AI tạm thời chưa phản hồi được. Bạn vui lòng thử lại sau ít giây.';
				}

				appendMessage('bot', reply);

				if (result.status === 200 && result.data && result.data.ok) {
					history.push({ role: 'user', text: question });
					history.push({ role: 'model', text: reply });
					if (history.length > 8) {
						history = history.slice(-8);
					}
				}
			})
			.catch(function () {
				if (typingEl && typingEl.parentNode) {
					typingEl.parentNode.removeChild(typingEl);
				}
				appendMessage(
					'bot',
					'Không thể kết nối mạng tới Trợ lý AI lúc này. Bạn vui lòng kiểm tra kết nối hoặc nhắn trực tiếp Zalo: ' +
						(config.zaloUrl || 'https://zalo.me/0979212849')
				);
			})
			.finally(function () {
				setBusy(false);
				if (isOpen) {
					inputEl.focus();
				}
			});
	}

	// Gắn các sự kiện tương tác nút bấm và biểu mẫu.
	toggleBtn.addEventListener('click', function () {
		setOpen(!isOpen);
	});

	if (closeBtn) {
		closeBtn.addEventListener('click', function () {
			setOpen(false);
		});
	}

	if (resetBtn) {
		resetBtn.addEventListener('click', function () {
			if (!isSending) {
				initConversation();
				inputEl.focus();
			}
		});
	}

	formEl.addEventListener('submit', function (event) {
		event.preventDefault();
		sendQuestion(inputEl.value);
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && isOpen) {
			setOpen(false);
			toggleBtn.focus();
		}
	});
})();
