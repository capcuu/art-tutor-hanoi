(function () {
  var sessions = [
    { n: "1", name: "Skill check", goal: "The teacher watches how the child holds the pencil, looks, and colors, then names a program that fits.", done: "You have seen the pencil grip, the line, and the coloring, and you have named a program that fits." },
    { n: "2", name: "Observation", goal: "The child looks closely at each apple, then draws the whole group.", done: "The picture shows the whole group of apples, each apple has its own place, and the color is on." },
    { n: "3", name: "Pencil control", goal: "The child can draw a straight line, a curve, and a zigzag on purpose.", done: "The straight line, the curve, and the zigzag are even, and one line drawing has been copied." },
    { n: "4", name: "Big shape", goal: "The child draws the largest outline first, so the whole object sits inside one shape.", done: "One object has a closed outline that fits the page, before any small details." },
    { n: "5", name: "Parts", goal: "The child adds the main parts, such as a stem or a handle, after the big shape.", done: "The big shape is still visible, and at least one part sits in the right place." },
    { n: "6", name: "Color", goal: "The child fills color inside the outline and leaves the paper around it clear.", done: "The color stays mostly inside the outline." },
    { n: "7", name: "Light and dark", goal: "The child puts one light area and one dark area on a simple object.", done: "You can point to a light part and a dark part on the same object." },
    { n: "8", name: "Near and far", goal: "The child makes one object larger and lower, and another smaller and higher.", done: "Two objects read as near and far." },
    { n: "9", name: "In front", goal: "The child draws one object overlapping another, so you can tell which is in front.", done: "The front object covers part of the one behind it." },
    { n: "10", name: "Texture", goal: "The child uses a different mark for a rough surface and a smooth surface.", done: "Two surfaces on the page do not look the same." },
    { n: "11", name: "From memory", goal: "The child looks, covers the object, and draws the main shape from memory.", done: "The drawing still has the main shape after the object is covered." },
    { n: "12", name: "My picture", goal: "The child makes one picture that uses looking, a clear line, and color.", done: "The picture has a subject, a line you can follow, and color." }
  ];

  var plans = { "1": "teacher-buoi-1.html", "2": "teacher.html", "3": "teacher-buoi-3.html" };

  function find(n) {
    return sessions.filter(function (s) { return s.n === String(n); })[0];
  }

  function loadState() {
    var saved = { mode: "continue", session: "2" };
    try {
      var stored = JSON.parse(localStorage.getItem("ath-sample-suki-session") || "null");
      if (stored && find(stored.session) && (stored.mode === "continue" || stored.mode === "new")) {
        saved = { mode: stored.mode, session: String(stored.session) };
      }
    } catch (err) { saved = { mode: "continue", session: "2" }; }
    return saved;
  }

  function parentSentence(state) {
    var lesson = find(state.session);
    var lead = state.mode === "continue" ? "Today, finish session " : "Today is session ";
    return lead + lesson.n + " — " + lesson.name + ". " + lesson.goal;
  }

  function fileName() {
    var path = location.pathname.split("/").pop();
    return path || "index.html";
  }

  function render() {
    var root = document.getElementById("roadmap-root");
    if (!root) return;
    var role = document.body.classList.contains("sample--teacher") ? "teacher" : (document.body.classList.contains("sample--admin") ? "admin" : "parent");
    var state = loadState();
    var current = Number(state.session);
    var now = find(state.session);
    var next = find(current + 1);
    var achieved = sessions.filter(function (s) { return Number(s.n) < current; });
    var upcoming = sessions.filter(function (s) { return Number(s.n) > current; });
    var here = fileName();

    var track = '<ol class="track track--twelve" aria-label="Progress for sessions 1 to 12">';
    sessions.forEach(function (s) {
      var cls = Number(s.n) < current ? "is-done" : (s.n === state.session ? "is-now" : "");
      var word = Number(s.n) < current ? "Done" : (s.n === state.session ? "Today" : "Coming up");
      var inner = '<span class="track__num">' + s.n + '</span><span><span class="track__state">' + word + '</span><span class="track__name">' + s.name + '</span></span>';
      var href = role === "teacher" ? plans[s.n] : (role === "parent" ? "#session-" + s.n : "");
      if (href) {
        var currentAttr = (role === "teacher" && href === here) || (role === "parent" && s.n === state.session) ? ' aria-current="page"' : "";
        track += '<li class="track__item ' + cls + '"><a href="' + href + '"' + currentAttr + '>' + inner + '</a></li>';
      } else {
        track += '<li class="track__item ' + cls + '"><span class="track__static">' + inner + '</span></li>';
      }
    });
    track += "</ol>";

    var html = "";
    html += '<p class="today-signal"><span class="today-signal__dot" aria-hidden="true"></span> ' + parentSentence(state) + "</p>";
    html += next
      ? '<p class="next-session">Next: Session ' + next.n + " — " + next.name + ".</p>"
      : '<p class="next-session">This is the last session in Basic Course 5–8.</p>';
    html += '<p class="skill-summary"><strong>Achieved:</strong> ' + (achieved.length ? achieved.map(function (s) { return s.name; }).join(", ") : "None yet") + ".</p>";
    html += '<p class="skill-summary"><strong>In progress:</strong> ' + now.name + ".</p>";
    html += '<p class="skill-summary"><strong>Coming up:</strong> ' + (upcoming.length ? upcoming.map(function (s) { return s.name; }).join(", ") : "None") + ".</p>";
    if (role === "teacher") {
      html += '<p class="assign-note">Today you teach only the assigned session: session ' + state.session + ". Sessions 1–3 open the written plans. Sessions 4–12 show the title and the goal. Opening another session does not change today’s lesson.</p>";
    }
    html += track;
    if (role === "parent") {
      html += '<ol class="roadmap">';
      sessions.forEach(function (s) {
        var cls = Number(s.n) < current ? "is-done" : (s.n === state.session ? "is-now" : "");
        var word = Number(s.n) < current ? "Done" : (s.n === state.session ? "Today" : "Coming up");
        html += '<li class="roadmap__item ' + cls + '" id="session-' + s.n + '"><div class="roadmap__head"><span class="roadmap__num">' + s.n + '</span><p class="roadmap__state">' + word + "</p></div><h2>" + s.name + "</h2><p>" + s.goal + "</p></li>";
      });
      html += "</ol>";
    }
    if (role === "teacher") {
      html += '<details class="fold"><summary>Done when, for each session</summary><div class="fold__body"><ul class="plain-list">';
      sessions.forEach(function (s) {
        html += "<li><strong>Session " + s.n + " — " + s.name + ".</strong> " + s.done + "</li>";
      });
      html += "</ul></div></details>";
    }
    root.innerHTML = html;
  }

  window.ATH_SESSIONS = sessions;
  window.ATH_parentSentence = parentSentence;
  window.ATH_renderRoadmap = render;
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", render);
  else render();
})();
