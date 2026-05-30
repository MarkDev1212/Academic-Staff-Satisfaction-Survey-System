// ===== DTU SURVEY AI CHATBOT =====
(function () {
  // Predefined intelligent responses (Amharic + English)
  const responses = {
    greet: {
      am: 'ሰላም! እኔ የDTU መጠይቅ ረዳት ነኝ። እንዴት ልርዳዎ?',
      en: 'Hello! I am the DTU Survey Assistant. How can I help you?'
    },
    howToFill: {
      am: 'መጠይቁን ለመሙላት፡ 1) አጠቃላይ መረጃ ይሙሉ 2) ለእያንዳንዱ ጥያቄ ✓ ምልክት ያስቀምጡ 3) ተጨማሪ አስተያየቶን ይጻፉ 4) "አስገባ" ይጫኑ።',
      en: 'To fill the survey: 1) Fill general info 2) Mark ✓ for each question 3) Write additional comments 4) Click "Submit".'
    },
    scale: {
      am: 'ሚዛኑ ማለት፡ 5=በጣም ከፍተኛ, 4=ከፍተኛ, 3=መካከለኛ, 2=ዝቅተኛ, 1=በጣም ዝቅተኛ ነው።',
      en: 'The scale means: 5=Very High, 4=High, 3=Medium, 2=Low, 1=Very Low.'
    },
    anonymous: {
      am: 'ይህ መጠይቅ ሙሉ በሙሉ ስም-አልባ ነው። ምላሽዎ ከማንነትዎ ጋር አይያያዝም።',
      en: 'This survey is completely anonymous. Your response is not linked to your identity.'
    },
    purpose: {
      am: 'ይህ ጥናት የዩኒቨርሲቲ ሰራተኞች እርካታና የስራ ምቾት ለማወቅ ነው። ውጤቱ ዩኒቨርሲቲውን ለማሻሻል ይጠቅማል።',
      en: 'This survey aims to understand staff satisfaction and work comfort. Results will be used to improve the university.'
    },
    sections: {
      am: 'መጠይቁ 6 ክፍሎች አሉት፡ ሀ) አደረጃጀት ለ) ግብዓት ሐ) ጥቅማጥቅም መ) ግንኙነት ረ) ስልጠና ሰ) መልካም አስተዳደር',
      en: 'The survey has 6 sections: A) Organization B) Resources C) Benefits D) Communication E) Training F) Good Governance'
    },
    time: {
      am: 'መጠይቁን ለመሙላት ከ10-15 ደቂቃ ይወስዳል።',
      en: 'The survey takes about 10-15 minutes to complete.'
    },
    default: {
      am: 'ይቅርታ፣ ያ ጥያቄ አልገባኝም። ስለ መጠይቁ አሞላ፣ ሚዛን ትርጉም፣ ወይም ሌላ ጉዳይ ይጠይቁ።',
      en: 'Sorry, I did not understand that. Ask me about how to fill the survey, scale meaning, or other topics.'
    }
  };

  const keywords = {
    greet:     ['ሰላም','hello','hi','hey','selam'],
    howToFill: ['እንዴት','ሞላ','fill','how','start','ጀምር','ምሙ'],
    scale:     ['ሚዛን','scale','ትርጉም','mean','5','4','3','2','1','ከፍተኛ','ዝቅተኛ'],
    anonymous: ['ስም','anonymous','ማንነት','identity','private','ሚስጥር'],
    purpose:   ['ለምን','why','purpose','ዓላማ','goal','objective'],
    sections:  ['ክፍሎ','section','ሀ','ለ','ሐ','part','ስንት'],
    time:      ['ጊዜ','time','minute','ደቂቃ','long','ረጅም'],
  };

  function getResponse(input) {
    const lower = input.toLowerCase();
    for (const [key, words] of Object.entries(keywords)) {
      if (words.some(w => lower.includes(w))) {
        return responses[key];
      }
    }
    return responses.default;
  }

  // Read language from the <html lang=""> attribute (server-side i18n system)
  function getLang() {
    return document.documentElement.lang || 'am';
  }

  // Build UI
  const btn = document.createElement('button');
  btn.id = 'chatbot-btn';
  btn.title = 'Survey Assistant';
  btn.innerHTML = '💬';
  document.body.appendChild(btn);

  const win = document.createElement('div');
  win.id = 'chatbot-window';
  win.innerHTML = `
    <div class="chat-header">
      <span>🤖 <span class="am">የDTU ረዳት</span><span class="en" style="display:none;">DTU Assistant</span></span>
      <button class="chat-close" id="chatClose">✕</button>
    </div>
    <div class="chat-messages" id="chatMessages"></div>
    <div class="chat-quick-btns" id="quickBtns">
      <button class="chat-quick-btn" data-key="howToFill">
        <span class="am">እንዴት ይሞላል?</span><span class="en" style="display:none;">How to fill?</span>
      </button>
      <button class="chat-quick-btn" data-key="scale">
        <span class="am">ሚዛን ትርጉም</span><span class="en" style="display:none;">Scale meaning</span>
      </button>
      <button class="chat-quick-btn" data-key="anonymous">
        <span class="am">ስም-አልባ?</span><span class="en" style="display:none;">Anonymous?</span>
      </button>
      <button class="chat-quick-btn" data-key="purpose">
        <span class="am">ዓላማ</span><span class="en" style="display:none;">Purpose</span>
      </button>
    </div>
    <div class="chat-input-row">
      <input type="text" id="chatInput" placeholder="ጥያቄ ይጻፉ... / Ask a question..."/>
      <button class="chat-send" id="chatSend">➤</button>
    </div>
  `;
  document.body.appendChild(win);

  function addMessage(text, type) {
    const msgs = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = `chat-msg ${type}`;
    div.textContent = text;
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
  }

  function sendMessage(text) {
    if (!text.trim()) return;
    addMessage(text, 'user');
    const resp = getResponse(text);
    const lang = getLang();
    setTimeout(() => addMessage(resp[lang] || resp.am, 'bot'), 400);
  }

  // Welcome message
  function showWelcome() {
    const msgs = document.getElementById('chatMessages');
    msgs.innerHTML = '';
    const lang = getLang();
    addMessage(responses.greet[lang], 'bot');
  }

  btn.addEventListener('click', function () {
    win.classList.toggle('open');
    if (win.classList.contains('open')) {
      showWelcome();
      document.getElementById('chatInput').focus();
    }
  });

  document.getElementById('chatClose').addEventListener('click', function () {
    win.classList.remove('open');
  });

  document.getElementById('chatSend').addEventListener('click', function () {
    const input = document.getElementById('chatInput');
    sendMessage(input.value);
    input.value = '';
  });

  document.getElementById('chatInput').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      sendMessage(this.value);
      this.value = '';
    }
  });

  document.getElementById('quickBtns').addEventListener('click', function (e) {
    const btn = e.target.closest('[data-key]');
    if (btn) {
      const key = btn.dataset.key;
      const lang = getLang();
      const resp = responses[key];
      if (resp) {
        addMessage(btn.querySelector(`.${lang}`)?.textContent || btn.textContent.trim(), 'user');
        setTimeout(() => addMessage(resp[lang] || resp.am, 'bot'), 400);
      }
    }
  });

  // Language is now server-side — the html[lang] attribute is set on page load.
  // No observer needed; the chatbot reads the correct language on each open.
})();
