(function () {
  'use strict';

  // ---------- Countdown timer ----------
  function pad(v) { return String(v).padStart(2, '0'); }

  function updateColor(minutes) {
    var timer = document.getElementById('timer');
    if (minutes >= 15) timer.className = 'green';
    else if (minutes >= 5) timer.className = 'yellow';
    else timer.className = 'red';
  }

  function startTimer() {
    var totalSeconds = 30 * 60;
    function update() {
      var minutes = Math.floor(totalSeconds / 60);
      var seconds = totalSeconds % 60;
      updateColor(minutes);
      document.getElementById('timer').textContent = pad(minutes) + ':' + pad(seconds);
      if (totalSeconds > 0) {
        totalSeconds--;
        setTimeout(update, 1000);
      } else {
        document.getElementById('timer').textContent = "Time's up";
      }
    }
    update();
  }

  // ---------- Verification ----------
  function resetButton(button, n) {
    button.textContent = 'Verify Challenge ' + n;
    button.classList.remove('failure', 'success', 'checking');
    button.disabled = false;
  }

  function verifyChallenge(n) {
    var button = document.getElementById('challenge' + n + 'Button');
    var reason = document.getElementById('challenge' + n + 'Reason');
    button.disabled = true;
    button.textContent = 'Checking...';
    button.classList.remove('failure', 'success');
    button.classList.add('checking');
    reason.textContent = '';

    fetch('verify-challenge-easy' + n + '.php', { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) throw new Error('Server returned ' + r.status);
        return r.text();
      })
      .then(function (text) {
        text = text.trim();
        button.classList.remove('checking');
        if (text === 'success') {
          button.textContent = 'Success';
          button.classList.add('success');
          button.disabled = false;
        } else {
          button.textContent = 'Failure';
          button.classList.add('failure');
          reason.textContent = text.replace(/^failure:?\s*/, '');
          setTimeout(function () { resetButton(button, n); }, 2500);
        }
      })
      .catch(function (err) {
        button.classList.remove('checking');
        button.textContent = 'Error';
        button.classList.add('failure');
        reason.textContent = err.message;
        setTimeout(function () { resetButton(button, n); }, 2500);
      });
  }

  document.querySelectorAll('.challenge-button').forEach(function (b) {
    b.addEventListener('click', function () { verifyChallenge(Number(b.dataset.challenge)); });
  });
  startTimer();
})();
