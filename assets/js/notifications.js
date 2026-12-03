/* =====================================================
   CTU DTS - notifications.js - FULL CODE
   Location: ctu-dts/assets/js/notifications.js
   Bell + Dropdown + Sound
   Sound OFF by default, i-ON sa Settings
   1-4 papers = 1 beep | 5+ papers = 3 beeps + shake
   ===================================================== */
(function () {
  var API = "../notifications.php";
  var lastUnread = -1;
  var soundOn = localStorage.getItem("ctu_notif_sound") === "on";
  var audioUnlocked = false,
    audioEl = null;

  function $(id) {
    return document.getElementById(id);
  }

  function unlockAudio() {
    if (audioUnlocked) return;
    audioUnlocked = true;
    try {
      audioEl = new Audio("../assets/sound/notification.wav");
      audioEl.volume = 0.9;
      audioEl.preload = "auto";
    } catch (e) {}
    try {
      var C = window.AudioContext || window.webkitAudioContext;
      if (C) {
        var ctx = new C();
        if (ctx.state === "suspended") ctx.resume();
        window.__ctuAudioCtx = ctx;
      }
    } catch (e) {}
  }
  document.addEventListener("click", unlockAudio);
  document.addEventListener("keydown", unlockAudio);

  function beepTone() {
    try {
      var ctx =
        window.__ctuAudioCtx ||
        new (window.AudioContext || window.webkitAudioContext)();
      window.__ctuAudioCtx = ctx;
      if (ctx.state === "suspended") ctx.resume();
      [880, 1174.66].forEach(function (f, i) {
        var o = ctx.createOscillator(),
          g = ctx.createGain();
        o.type = "sine";
        o.frequency.value = f;
        g.gain.value = 0.0001;
        o.connect(g);
        g.connect(ctx.destination);
        var t = ctx.currentTime + i * 0.16;
        g.gain.setValueAtTime(0.0001, t);
        g.gain.exponentialRampToValueAtTime(0.25, t + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, t + 0.22);
        o.start(t);
        o.stop(t + 0.25);
      });
    } catch (e) {}
  }

  function beep(times) {
    times = times || 1;
    var count = 0;
    function one() {
      if (audioEl) {
        audioEl.currentTime = 0;
        var p = audioEl.play();
        if (p)
          p.catch(function () {
            beepTone();
          });
      } else beepTone();
      count++;
      if (count < times) setTimeout(one, 450);
    }
    one();
  }

  function playSound(unread) {
    if (!soundOn) return;
    // Marami nang papers = mas urgent
    if (unread >= 5) {
      beep(3);
      var bell = $("notifBell");
      if (bell) {
        bell.classList.add("bell-urgent");
        setTimeout(function () {
          bell.classList.remove("bell-urgent");
        }, 4000);
      }
    } else {
      beep(1);
    }
  }

  function esc(s) {
    var d = document.createElement("div");
    d.textContent = s || "";
    return d.innerHTML;
  }
  function fmtTime(raw) {
    if (!raw) return "";
    var d = new Date(String(raw).replace(" ", "T"));
    if (isNaN(d)) return String(raw);
    var now = new Date();
    var diff = (now - d) / 1000;
    if (diff < 60) return "Just now";
    if (diff < 3600) return Math.floor(diff / 60) + "m ago";
    if (diff < 86400) return Math.floor(diff / 3600) + "h ago";
    return d.toLocaleDateString("en", { month: "short", day: "numeric" });
  }

  function render(list, unread) {
    var badge = $("notifCount"),
      box = $("notifList");
    if (badge) {
      badge.textContent = unread > 99 ? "99+" : unread;
      badge.style.display = unread > 0 ? "flex" : "none";
      badge.classList.toggle("hidden-badge", unread === 0);
    }
    if (!box) return;
    if (!list || !list.length) {
      box.innerHTML =
        '<div class="notif-item empty">No new notifications.</div>';
      return;
    }
    box.innerHTML = list
      .slice(0, 5)
      .map(function (n) {
        return (
          '<div class="notif-item' +
          (n.is_read === "0" || n.is_read === 0 || n.is_read === false
            ? " unread"
            : "") +
          '" onclick="window.location.href=\'receive.html\'">' +
          '<div class="notif-text"><b>' +
          esc(n.title || "Notification") +
          "</b><span>" +
          esc(n.message || "") +
          "</span><small>" +
          fmtTime(n.created_at) +
          "</small></div></div>"
        );
      })
      .join("");
    var dash = document.getElementById("dashboardNotifList");
    if (dash) dash.innerHTML = box.innerHTML;
  }

  async function fetchNotifs() {
    try {
      var res = await fetch(API);
      var data = await res.json();
      var list = Array.isArray(data)
        ? data
        : data.data || data.notifications || [];
      var unread = list.filter(function (n) {
        return n.is_read === "0" || n.is_read === 0 || n.is_read === false;
      }).length;

      // Fallback: walang notifications table, bilangin yung For Receive sa documents
      if (!list.length) {
        try {
          var r2 = await fetch("../get_documents.php");
          var d2 = await r2.json();
          var docs = Array.isArray(d2) ? d2 : d2.data || d2.documents || [];
          var pending = docs.filter(function (d) {
            return (
              (d.to_office || "") === "MIS Office" &&
              (d.status || "").toLowerCase() !== "received" &&
              (d.status || "").toLowerCase() !== "returned"
            );
          });
          unread = pending.length;
          list = pending.slice(0, 5).map(function (d) {
            return {
              title: "New Document - " + d.tracking_code,
              message:
                (d.document_name || "") + " from " + (d.from_office || ""),
              is_read: 0,
              created_at: d.created_at || d.date_submitted,
            };
          });
        } catch (e) {}
      }

      render(list, unread);

      // Tumunog lang pag DUMAMI yung unread, hindi pag refresh lang
      if (lastUnread !== -1 && unread > lastUnread) {
        playSound(unread);
      }
      lastUnread = unread;
    } catch (e) {}
  }

  var bell = $("notifBell");
  if (bell) {
    bell.addEventListener("click", function (e) {
      e.stopPropagation();
      var dd = $("notifDropdown");
      if (dd) dd.classList.toggle("show");
    });
  }

  var soundBtn = $("notifSoundBtn");
  if (soundBtn) {
    soundBtn.innerHTML = soundOn
      ? '<i class="bi bi-volume-up-fill"></i> Sound On'
      : '<i class="bi bi-volume-mute-fill"></i> Sound Off';
    soundBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      unlockAudio();
      soundOn = !soundOn;
      localStorage.setItem("ctu_notif_sound", soundOn ? "on" : "off");
      soundBtn.innerHTML = soundOn
        ? '<i class="bi bi-volume-up-fill"></i> Sound On'
        : '<i class="bi bi-volume-mute-fill"></i> Sound Off';
      if (soundOn) beep(1);
    });
  }

  // Sync sa Settings toggle: pag binago sa Settings, mag-update din dito
  window.addEventListener("storage", function (e) {
    if (e.key === "ctu_notif_sound") {
      soundOn = e.newValue === "on";
      if (soundBtn)
        soundBtn.innerHTML = soundOn
          ? '<i class="bi bi-volume-up-fill"></i> Sound On'
          : '<i class="bi bi-volume-mute-fill"></i> Sound Off';
    }
  });

  fetchNotifs();
  setInterval(fetchNotifs, 15000);
})();
