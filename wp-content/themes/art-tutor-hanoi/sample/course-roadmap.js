(function () {
  // Course 1 — default active pool (12).
  var course1 = [
    { id: "1", name: "Skill check", nameVi: "Kiểm tra kỹ năng", goal: "The teacher watches how the child holds the pencil, looks, and colors, then names a program that fits.", done: "You have seen the pencil grip, the line, and the coloring, and you have named a program that fits.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/c/c7/Child_engaged_in_drawing_activity_with_adult_guidance_indoors_during_daytime_at_home_-_Flickr_-_nenad53.jpg/500px-Child_engaged_in_drawing_activity_with_adult_guidance_indoors_during_daytime_at_home_-_Flickr_-_nenad53.jpg", alt: "A child drawing while an adult sits beside them" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/b/b1/Pencil.jpg/500px-Pencil.jpg", alt: "Pencil points" }
    ] },
    { id: "2", name: "Observation", nameVi: "Quan sát", goal: "The child looks closely at each apple, then draws the whole group.", done: "The picture shows the whole group of apples, each apple has its own place, and the color is on.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/8/89/Compotier%2C_verre_et_pommes%2C_par_Paul_C%C3%A9zanne.jpg/500px-Compotier%2C_verre_et_pommes%2C_par_Paul_C%C3%A9zanne.jpg", alt: "A still life of apples" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/e/ee/Apples.jpg/500px-Apples.jpg", alt: "A group of apples in different colors" }
    ] },
    { id: "3", name: "Pencil control", nameVi: "Kiểm soát bút", goal: "The child can draw a straight line, a curve, and a zigzag on purpose.", done: "The straight line, the curve, and the zigzag are even, and one line drawing has been copied.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/6/68/Ia_geometric_line_drawing_composed_of_straight_lines%2C_curves%2C_and_loops%2C_drawn_around_a_grid_pattern_of_dots.jpg/500px-Ia_geometric_line_drawing_composed_of_straight_lines%2C_curves%2C_and_loops%2C_drawn_around_a_grid_pattern_of_dots.jpg", alt: "Straight lines, curves, and loops" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/2b/Circle%2C_curves_and_straight_line_diagram.png/500px-Circle%2C_curves_and_straight_line_diagram.png", alt: "A straight line, a curve, and a circle" }
    ] },
    { id: "4", name: "Big shape", nameVi: "Hình lớn", goal: "The child draws the largest outline first, so the whole object sits inside one shape.", done: "One object has a closed outline that fits the page, before any small details.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/27/Green_apple.jpg/500px-Green_apple.jpg", alt: "One whole apple" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/8/87/Mug.jpg/500px-Mug.jpg", alt: "One cup" }
    ] },
    { id: "5", name: "Parts", nameVi: "Các phần", goal: "The child adds the main parts, such as a stem or a handle, after the big shape.", done: "The big shape is still visible, and at least one part sits in the right place.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/1/15/Red_Apple.jpg/500px-Red_Apple.jpg", alt: "An apple with a stem" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/0/0f/Golden_Delicious_apples.jpg/500px-Golden_Delicious_apples.jpg", alt: "An apple and the inside of an apple" }
    ] },
    { id: "6", name: "Color", nameVi: "Màu sắc", goal: "The child fills color inside the outline and leaves the paper around it clear.", done: "The color stays mostly inside the outline.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/5/50/Crayons_beside_child_coloring_%28Unsplash%29.jpg/500px-Crayons_beside_child_coloring_%28Unsplash%29.jpg", alt: "Crayons beside a drawing" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Child_drawing_age_3_crayon_on_paper.jpg/500px-Child_drawing_age_3_crayon_on_paper.jpg", alt: "A drawing filled with crayon color" }
    ] },
    { id: "7", name: "Light and dark", nameVi: "Sáng tối", goal: "The child puts one light area and one dark area on a simple object.", done: "You can point to a light part and a dark part on the same object.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/1/15/Red_Apple.jpg/500px-Red_Apple.jpg", alt: "A bright apple and its shadow" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/8/87/Mug.jpg/500px-Mug.jpg", alt: "A cup and a dark shadow" }
    ] },
    { id: "8", name: "Near and far", nameVi: "Gần xa", goal: "The child makes one object larger and lower, and another smaller and higher.", done: "Two objects read as near and far.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7a/Amboy_%28California%2C_USA%29%2C_Hist._Route_66_--_2012_--_1.jpg/500px-Amboy_%28California%2C_USA%29%2C_Hist._Route_66_--_2012_--_1.jpg", alt: "A road that looks large nearby and small far away" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/25/Wooden_and_bamboo_facades_of_dwellings_with_sudare_in_a_cobbled_street_of_Gion%2C_perspective_effect_with_vanishing_point%2C_Kyoto%2C_Japan.jpg/500px-Wooden_and_bamboo_facades_of_dwellings_with_sudare_in_a_cobbled_street_of_Gion%2C_perspective_effect_with_vanishing_point%2C_Kyoto%2C_Japan.jpg", alt: "A street that gets smaller as it goes away" }
    ] },
    { id: "9", name: "In front", nameVi: "Phía trước", goal: "The child draws one object overlapping another, so you can tell which is in front.", done: "The front object covers part of the one behind it.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/3/38/Paul_C%C3%A9zanne_-_The_Basket_of_Apples_-_1926.252_-_Art_Institute_of_Chicago.jpg/500px-Paul_C%C3%A9zanne_-_The_Basket_of_Apples_-_1926.252_-_Art_Institute_of_Chicago.jpg", alt: "Apples and a cloth, with some objects in front of others" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/e/ee/Apples.jpg/500px-Apples.jpg", alt: "Apples sitting in front of other apples" }
    ] },
    { id: "10", name: "Texture", nameVi: "Chất liệu", goal: "The child uses a different mark for a rough surface and a smooth surface.", done: "Two surfaces on the page do not look the same.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/0/08/Tree_bark.jpg/500px-Tree_bark.jpg", alt: "Rough tree bark" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7d/Smooth_pebbles_on_the_beach.jpg/500px-Smooth_pebbles_on_the_beach.jpg", alt: "Smooth pebbles" }
    ] },
    { id: "11", name: "From memory", nameVi: "Từ trí nhớ", goal: "The child looks, covers the object, and draws the main shape from memory.", done: "The drawing still has the main shape after the object is covered.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/77/Child_drawing.jpg/500px-Child_drawing.jpg", alt: "A child drawing" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/1/15/Red_Apple.jpg/500px-Red_Apple.jpg", alt: "An apple to look at and then remember" }
    ] },
    { id: "12", name: "My picture", nameVi: "Bức tranh của em", goal: "The child makes one picture that uses looking, a clear line, and color.", done: "The picture has a subject, a line you can follow, and color.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Child_drawing_age_3_crayon_on_paper.jpg/500px-Child_drawing_age_3_crayon_on_paper.jpg", alt: "A finished crayon drawing" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/3/3f/Lao_child_drawing_of_a_village.jpg/500px-Lao_child_drawing_of_a_village.jpg", alt: "A finished picture of a village" }
    ] }
  ];

  // Course 2 — default inactive bank (age 5–8).
  var course2 = [
    { id: "c2-1", name: "Soft hard", nameVi: "Mềm cứng", goal: "The child makes one soft mark and one hard mark on purpose.", done: "You can point to a soft mark and a hard mark on the page.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/0/08/Tree_bark.jpg/500px-Tree_bark.jpg", alt: "Rough texture" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7d/Smooth_pebbles_on_the_beach.jpg/500px-Smooth_pebbles_on_the_beach.jpg", alt: "Smooth texture" }
    ] },
    { id: "c2-2", name: "Fast sketch", nameVi: "Phác nhanh", goal: "The child sketches the big shape quickly before adding detail.", done: "One quick outline of the whole subject is on the page.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/77/Child_drawing.jpg/500px-Child_drawing.jpg", alt: "A child sketching" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/2b/Circle%2C_curves_and_straight_line_diagram.png/500px-Circle%2C_curves_and_straight_line_diagram.png", alt: "Simple lines" }
    ] },
    { id: "c2-3", name: "Big small", nameVi: "To nhỏ", goal: "The child draws one large object and one small object on the same page.", done: "One shape is clearly larger than the other.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/27/Green_apple.jpg/500px-Green_apple.jpg", alt: "A large apple" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/e/ee/Apples.jpg/500px-Apples.jpg", alt: "Apples of different sizes" }
    ] },
    { id: "c2-4", name: "Behind", nameVi: "Phía sau", goal: "The child draws one object partly hidden behind another.", done: "The back object is partly covered by the front one.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/3/38/Paul_C%C3%A9zanne_-_The_Basket_of_Apples_-_1926.252_-_Art_Institute_of_Chicago.jpg/500px-Paul_C%C3%A9zanne_-_The_Basket_of_Apples_-_1926.252_-_Art_Institute_of_Chicago.jpg", alt: "Objects overlapping" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/e/ee/Apples.jpg/500px-Apples.jpg", alt: "Apples in a group" }
    ] },
    { id: "c2-5", name: "Soft shadow", nameVi: "Bóng mềm", goal: "The child adds a soft shadow next to a simple object.", done: "A soft dark area sits beside the object.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/1/15/Red_Apple.jpg/500px-Red_Apple.jpg", alt: "An apple with shadow" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/8/87/Mug.jpg/500px-Mug.jpg", alt: "A cup with shadow" }
    ] },
    { id: "c2-6", name: "Happy sad color", nameVi: "Màu vui buồn", goal: "The child chooses warm colors for a happy feeling and cool colors for a quiet feeling.", done: "Two areas use different color feelings.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/5/50/Crayons_beside_child_coloring_%28Unsplash%29.jpg/500px-Crayons_beside_child_coloring_%28Unsplash%29.jpg", alt: "Crayons" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Child_drawing_age_3_crayon_on_paper.jpg/500px-Child_drawing_age_3_crayon_on_paper.jpg", alt: "A colorful drawing" }
    ] },
    { id: "c2-7", name: "Mix two", nameVi: "Trộn hai màu", goal: "The child mixes two colors to make a third on the page.", done: "A mixed color appears between or over the two starting colors.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/5/50/Crayons_beside_child_coloring_%28Unsplash%29.jpg/500px-Crayons_beside_child_coloring_%28Unsplash%29.jpg", alt: "Crayons for mixing" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Child_drawing_age_3_crayon_on_paper.jpg/500px-Child_drawing_age_3_crayon_on_paper.jpg", alt: "Mixed colors on paper" }
    ] },
    { id: "c2-8", name: "Repeat", nameVi: "Lặp lại", goal: "The child repeats one simple mark or shape across the page.", done: "The same mark appears several times in a clear pattern.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/6/68/Ia_geometric_line_drawing_composed_of_straight_lines%2C_curves%2C_and_loops%2C_drawn_around_a_grid_pattern_of_dots.jpg/500px-Ia_geometric_line_drawing_composed_of_straight_lines%2C_curves%2C_and_loops%2C_drawn_around_a_grid_pattern_of_dots.jpg", alt: "Repeated marks" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/2b/Circle%2C_curves_and_straight_line_diagram.png/500px-Circle%2C_curves_and_straight_line_diagram.png", alt: "Simple repeated shapes" }
    ] },
    { id: "c2-9", name: "Simple face", nameVi: "Khuôn mặt đơn giản", goal: "The child draws a simple face with eyes, nose, and mouth in place.", done: "A face with the main features is on the page.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/77/Child_drawing.jpg/500px-Child_drawing.jpg", alt: "A child drawing a face" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/3/3f/Lao_child_drawing_of_a_village.jpg/500px-Lao_child_drawing_of_a_village.jpg", alt: "A child’s drawing" }
    ] },
    { id: "c2-10", name: "My day", nameVi: "Ngày của em", goal: "The child draws one moment from their day with a clear subject.", done: "The picture shows one moment you can name.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Child_drawing_age_3_crayon_on_paper.jpg/500px-Child_drawing_age_3_crayon_on_paper.jpg", alt: "A child’s day picture" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/3/3f/Lao_child_drawing_of_a_village.jpg/500px-Lao_child_drawing_of_a_village.jpg", alt: "A scene drawing" }
    ] },
    { id: "c2-11", name: "Favorite things", nameVi: "Điều yêu thích", goal: "The child draws two favorite things with a clear outline and color.", done: "Two favorite subjects are clear on the page.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/27/Green_apple.jpg/500px-Green_apple.jpg", alt: "A favorite object" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/8/87/Mug.jpg/500px-Mug.jpg", alt: "Another object" }
    ] },
    { id: "c2-12", name: "Show piece", nameVi: "Tác phẩm trưng bày", goal: "The child finishes one careful picture to show the class.", done: "One finished picture is ready to show.", examples: [
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Child_drawing_age_3_crayon_on_paper.jpg/500px-Child_drawing_age_3_crayon_on_paper.jpg", alt: "A finished piece" },
      { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/3/3f/Lao_child_drawing_of_a_village.jpg/500px-Lao_child_drawing_of_a_village.jpg", alt: "A show piece" }
    ] }
  ];

  var catalog = {};
  course1.concat(course2).forEach(function (s) { catalog[s.id] = s; });

  var sessions = course1.slice();
  var inactive = course2.slice();

  var plans = { "1": "teacher-buoi-1.html?v=pool-1", "2": "teacher.html?v=pool-1", "3": "teacher-buoi-3.html?v=pool-1" };
  var POOL_KEY = "ath-sample-suki-pools";
  var ORDER_KEY = "ath-sample-suki-order";

  var reviews = {
    "1": {
      marks: [
        { label: "Pencil grip is correct", stars: 2 },
        { label: "The line is confident", stars: 1 },
        { label: "Started without waiting to be told", stars: 3 },
        { label: "Looked, then drew", stars: 2 },
        { label: "Chose the colors", stars: 3 }
      ],
      note: [
        { label: "Done", text: "We looked at the pencil grip, the line, starting on her own, looking, and the colors." },
        { label: "Worked", text: "She started without waiting, and she chose the colors." },
        { label: "To practice", text: "The line still needs a steadier hand." },
        { label: "Next time", text: "Practice the line, then move to Observation." }
      ]
    }
  };

  var artwork = [
    "v1789996048/suki-2/nvbib2pln4blg05wjowx.jpg",
    "v1792396639/suki-2/gzkbwi7kwtzuzeho4edi.jpg",
    "v1792396638/suki-2/scco8ptquesaijxztj5d.jpg",
    "v1788090861/suki-2/sgx4v4jj0w6mcapvkvga.jpg",
    "v1796315155/suki-2/thxlhxaz4zhu9yos2tfs.jpg",
    "v1796315171/suki-2/gogmi2nmequbpkxm8koz.jpg",
    "v1796315295/suki-2/elclqnprj4cptetrjujn.jpg",
    "v1796315310/suki-2/sgpom4dltft1cnhnc1bx.jpg",
    "v1796116957/suki-2/nwgjkr7fmb13bijpis9t.jpg",
    "v1796065517/suki-2/qvbtl1mfxkiss1qli6n5.jpg"
  ];

  function find(n) {
    return sessions.filter(function (s) { return s.n === String(n); })[0];
  }

  function findById(id) {
    return catalog[String(id)] || null;
  }

  function poolOf(id) {
    var key = String(id);
    for (var i = 0; i < sessions.length; i++) if (sessions[i].id === key) return "active";
    for (var j = 0; j < inactive.length; j++) if (inactive[j].id === key) return "inactive";
    return "";
  }

  function listFor(pool) {
    return pool === "inactive" ? inactive : sessions;
  }

  function renumber() {
    sessions.forEach(function (s, i) { s.n = String(i + 1); });
    inactive.forEach(function (s) { s.n = ""; });
  }

  function savePools() {
    try {
      localStorage.setItem(POOL_KEY, JSON.stringify({
        active: sessions.map(function (s) { return s.id; }),
        inactive: inactive.map(function (s) { return s.id; })
      }));
    } catch (err) {}
  }

  function applyIds(activeIds, inactiveIds) {
    if (!Array.isArray(activeIds) || !Array.isArray(inactiveIds)) return false;
    if (activeIds.length !== 12 || inactiveIds.length !== 12) return false;
    var nextActive = [];
    var nextInactive = [];
    var seen = {};
    function take(ids, out) {
      for (var i = 0; i < ids.length; i++) {
        var key = String(ids[i]);
        if (!catalog[key] || seen[key]) return false;
        seen[key] = true;
        out.push(catalog[key]);
      }
      return true;
    }
    if (!take(activeIds, nextActive) || !take(inactiveIds, nextInactive)) return false;
    if (Object.keys(seen).length !== 24) return false;
    sessions = nextActive;
    inactive = nextInactive;
    return true;
  }

  function loadPools() {
    try {
      var stored = JSON.parse(localStorage.getItem(POOL_KEY) || "null");
      if (stored && applyIds(stored.active, stored.inactive)) return;
      // Migrate older active-only order if present.
      var order = JSON.parse(localStorage.getItem(ORDER_KEY) || "null");
      if (Array.isArray(order) && order.length === 12) {
        var rest = course2.map(function (s) { return s.id; });
        var activeIds = [];
        var used = {};
        order.forEach(function (id) {
          var key = String(id);
          if (catalog[key] && !used[key]) {
            activeIds.push(key);
            used[key] = true;
          }
        });
        course1.forEach(function (s) {
          if (activeIds.length < 12 && !used[s.id]) {
            activeIds.push(s.id);
            used[s.id] = true;
          }
        });
        var inactiveIds = [];
        course1.concat(course2).forEach(function (s) {
          if (!used[s.id]) inactiveIds.push(s.id);
        });
        if (applyIds(activeIds, inactiveIds)) return;
      }
    } catch (err) {}
    sessions = course1.slice();
    inactive = course2.slice();
  }

  function reorderInPool(pool, fromId, toId, placeAfter) {
    var list = listFor(pool);
    var fromIdx = -1;
    var toIdx = -1;
    list.forEach(function (s, i) {
      if (s.id === String(fromId)) fromIdx = i;
      if (s.id === String(toId)) toIdx = i;
    });
    if (fromIdx < 0 || toIdx < 0 || fromIdx === toIdx) return false;
    var moved = list.splice(fromIdx, 1)[0];
    if (fromIdx < toIdx) toIdx -= 1;
    list.splice(placeAfter ? toIdx + 1 : toIdx, 0, moved);
    renumber();
    savePools();
    return true;
  }

  // Cross-list: swap dragged card with drop target (keeps active length 12).
  function swapAcross(fromId, toId) {
    var fromPool = poolOf(fromId);
    var toPool = poolOf(toId);
    if (!fromPool || !toPool || fromPool === toPool) return false;
    var fromList = listFor(fromPool);
    var toList = listFor(toPool);
    var fromIdx = -1;
    var toIdx = -1;
    fromList.forEach(function (s, i) { if (s.id === String(fromId)) fromIdx = i; });
    toList.forEach(function (s, i) { if (s.id === String(toId)) toIdx = i; });
    if (fromIdx < 0 || toIdx < 0) return false;
    var a = fromList[fromIdx];
    var b = toList[toIdx];
    fromList[fromIdx] = b;
    toList[toIdx] = a;
    renumber();
    savePools();
    return true;
  }

  function moveCard(fromId, toId, placeAfter) {
    if (!fromId || !toId || fromId === toId) return false;
    var fromPool = poolOf(fromId);
    var toPool = poolOf(toId);
    if (!fromPool || !toPool) return false;
    if (fromPool === toPool) return reorderInPool(fromPool, fromId, toId, placeAfter);
    return swapAcross(fromId, toId);
  }

  loadPools();
  renumber();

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

  function bilingual(role) {
    return role === "admin" || role === "teacher";
  }

  function displayName(s, role) {
    if (bilingual(role) && s.nameVi) return s.name + " / " + s.nameVi;
    return s.name;
  }

  function statusLabel(word, role) {
    if (!bilingual(role)) return word;
    if (word === "Done") return "Done / Đã xong";
    if (word === "Today") return "Today / Hôm nay";
    return word;
  }

  function syncAdminSelect() {
    var select = document.getElementById("session-select");
    if (!select) return;
    var keep = select.value;
    select.innerHTML = "";
    sessions.forEach(function (s) {
      var option = document.createElement("option");
      option.value = s.n;
      option.textContent = "Session " + s.n + " — " + displayName(s, "admin");
      select.appendChild(option);
    });
    if (find(keep)) select.value = keep;
  }

  function parentSentence(state) {
    var lesson = find(state.session);
    if (!lesson) return "";
    var lead = state.mode === "continue" ? "Today, finish session " : "Today is session ";
    return lead + lesson.n + " — " + lesson.name + ". " + lesson.goal;
  }

  function fileName() {
    var path = location.pathname.split("/").pop();
    return path || "index.html";
  }

  function statusWord(s, today) {
    if (Number(s.n) < Number(today)) return "Done";
    if (s.n === String(today)) return "Today";
    return "Coming up";
  }

  function exampleHtml(s) {
    if (!s || !s.examples || !s.examples.length) return "";
    var html = '<figure class="session-examples">';
    s.examples.forEach(function (img) {
      html += '<img src="' + img.src + '" alt="' + img.alt + '" width="500" height="375">';
    });
    html += "<figcaption>Example pictures</figcaption></figure>";
    return html;
  }

  function artworkHtml(s) {
    var seed = parseInt(String(s.id).replace(/\D/g, ""), 10) || 1;
    var start = ((seed - 1) * 2) % artwork.length;
    var picks = [artwork[start], artwork[(start + 1) % artwork.length]];
    var html = '<figure class="session-examples">';
    picks.forEach(function (id) {
      html += '<img src="https://res.cloudinary.com/dmmlu0ebu/image/upload/c_limit,w_600/' + id + '" alt="Suki’s artwork" width="500" height="375">';
    });
    html += "<figcaption>Suki’s artwork</figcaption></figure>";
    return html;
  }

  function esc(text) {
    return String(text).replace(/[&<>"]/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[ch];
    });
  }

  function starGlyph(n) {
    return "★★★".slice(0, n) + "☆☆☆".slice(0, 3 - n);
  }

  function reviewHtml(s) {
    var review = reviews[s.id];
    if (!review) return "";
    var html = '<section class="parent-eval" aria-label="Teacher’s marks">';
    html += "<h3>Teacher’s marks</h3><ul class=\"parent-stars\">";
    review.marks.forEach(function (mark) {
      var words = mark.stars === 1 ? "1 star" : mark.stars + " stars";
      html += "<li><span>" + esc(mark.label) + '</span><span class="parent-stars__mark" aria-label="' + words + '">' + starGlyph(mark.stars) + "</span></li>";
    });
    html += '</ul><div class="parent-note"><h3>Note for you</h3>';
    review.note.forEach(function (part) {
      html += "<p><strong>" + esc(part.label) + ".</strong> " + esc(part.text) + "</p>";
    });
    html += "</div></section>";
    return html;
  }

  function detailHtml(s, role, today, here) {
    if (!s || !s.n) return "";
    var word = statusWord(s, today);
    var cls = word === "Done" ? "is-done" : (word === "Today" ? "is-now" : "");
    var html = '<article class="roadmap__item ' + cls + '" id="session-detail"><div class="roadmap__head"><span class="roadmap__num">' + s.n + '</span><p class="roadmap__state">' + esc(statusLabel(word, role)) + "</p></div><h2>" + esc(displayName(s, role)) + "</h2><p>" + esc(s.goal) + "</p>";
    var evaluated = role === "parent" && word === "Done" && reviews[s.id];
    html += (role === "parent" && word === "Done") ? artworkHtml(s) : exampleHtml(s);
    if (evaluated) html += reviewHtml(s);
    if (role === "teacher") {
      html += '<p class="done-cue"><strong>Done when:</strong> ' + esc(s.done) + "</p>";
      var plan = plans[s.id];
      if (plan) {
        var currentAttr = plan.split("?")[0] === here ? ' aria-current="page"' : "";
        html += '<p class="plan-link"><a href="' + plan + '"' + currentAttr + ">Open the written plan</a></p>";
      }
    }
    html += "</article>";
    return html;
  }

  function clearDropMarks(root) {
    root.querySelectorAll(".track__item").forEach(function (item) {
      item.classList.remove("is-drop-before", "is-drop-after", "is-dragging");
    });
  }

  function placeAfterFromPoint(item, clientX, clientY) {
    var rect = item.getBoundingClientRect();
    var x = clientX - rect.left;
    var y = clientY - rect.top;
    if (rect.width >= rect.height) return x > rect.width / 2;
    return y > rect.height / 2;
  }

  function cardInner(s, role, state, openN, bank) {
    var title = esc(displayName(s, role));
    if (bank) {
      return '<span class="track__name">' + title + "</span>";
    }
    var word = statusWord(s, state.session);
    var upcoming = word === "Coming up";
    if (upcoming) return '<span class="track__name">' + title + "</span>";
    return '<span class="track__num">' + s.n + '</span><span><span class="track__state">' + esc(statusLabel(word, role)) + '</span><span class="track__name">' + title + "</span></span>";
  }

  function cardHtml(s, role, state, openN, bank) {
    var word = bank ? "" : statusWord(s, state.session);
    var cls = bank ? "is-bank" : (word === "Done" ? "is-done" : (word === "Today" ? "is-now" : "is-upcoming"));
    if (!bank && s.n === openN) cls += " is-open";
    var label = bank
      ? ' aria-label="' + esc(displayName(s, role)) + ' (inactive)"'
      : (word === "Coming up" ? ' aria-label="Session ' + s.n + " — " + esc(displayName(s, role)) + '"' : "");
    var openAttr = bank ? "" : ' data-open-session="' + s.n + '" aria-pressed="' + (s.n === openN ? "true" : "false") + '" aria-controls="session-detail"';
    return '<li class="track__item ' + cls + '" data-session-id="' + s.id + '" data-pool="' + (bank ? "inactive" : "active") + '"><button type="button"' + openAttr + label + ">" + cardInner(s, role, state, openN, bank) + "</button></li>";
  }

  function openSessionDetail(root, role, state, here, button, openRef) {
    var n = button.getAttribute("data-open-session");
    if (!n) return;
    var openLesson = find(n);
    if (openLesson) openRef.id = openLesson.id;
    root.querySelectorAll("[data-open-session]").forEach(function (other) {
      var on = other === button;
      other.setAttribute("aria-pressed", on ? "true" : "false");
      other.parentNode.classList.toggle("is-open", on);
    });
    root.querySelector("[data-session-detail]").innerHTML = detailHtml(find(n), role, state.session, here);
  }

  function bindAdminSort(root, role, state, here, openId) {
    var openRef = { id: openId };
    var drag = null;
    var suppressClick = false;

    function finishDrag(clientX, clientY) {
      if (!drag) return;
      var fromId = drag.fromId;
      var ghost = drag.ghost;
      var item = drag.item;
      var target = document.elementFromPoint(clientX, clientY);
      var over = target && target.closest ? target.closest(".track__item") : null;
      var after = false;
      var toId = null;
      if (over && root.contains(over) && over.getAttribute("data-session-id") !== fromId) {
        toId = over.getAttribute("data-session-id");
        after = placeAfterFromPoint(over, clientX, clientY);
      }
      if (ghost && ghost.parentNode) ghost.parentNode.removeChild(ghost);
      clearDropMarks(root);
      document.body.classList.remove("is-sorting-track");
      drag = null;
      if (toId && moveCard(fromId, toId, after)) {
        suppressClick = true;
        render(openRef.id);
        if (typeof window.ATH_onRoadmapReorder === "function") window.ATH_onRoadmapReorder();
        return;
      }
      if (item) item.classList.remove("is-dragging");
    }

    function onPointerMove(event) {
      if (!drag) return;
      var dx = event.clientX - drag.startX;
      var dy = event.clientY - drag.startY;
      if (!drag.active) {
        if ((dx * dx + dy * dy) < 36) return;
        drag.active = true;
        suppressClick = true;
        drag.item.classList.add("is-dragging");
        document.body.classList.add("is-sorting-track");
        var ghost = drag.item.cloneNode(true);
        ghost.classList.add("track__ghost");
        ghost.removeAttribute("data-session-id");
        ghost.querySelectorAll("button").forEach(function (btn) {
          btn.setAttribute("tabindex", "-1");
          btn.setAttribute("disabled", "");
        });
        document.body.appendChild(ghost);
        drag.ghost = ghost;
        drag.offsetX = event.clientX - drag.item.getBoundingClientRect().left;
        drag.offsetY = event.clientY - drag.item.getBoundingClientRect().top;
      }
      event.preventDefault();
      drag.ghost.style.width = drag.item.offsetWidth + "px";
      drag.ghost.style.left = (event.clientX - drag.offsetX) + "px";
      drag.ghost.style.top = (event.clientY - drag.offsetY) + "px";
      clearDropMarks(root);
      drag.item.classList.add("is-dragging");
      var target = document.elementFromPoint(event.clientX, event.clientY);
      var over = target && target.closest ? target.closest(".track__item") : null;
      if (over && root.contains(over) && over !== drag.item) {
        over.classList.add(placeAfterFromPoint(over, event.clientX, event.clientY) ? "is-drop-after" : "is-drop-before");
      }
    }

    function onPointerUp(event) {
      window.removeEventListener("pointermove", onPointerMove, true);
      window.removeEventListener("pointerup", onPointerUp, true);
      window.removeEventListener("pointercancel", onPointerUp, true);
      if (!drag) return;
      if (drag.active) finishDrag(event.clientX, event.clientY);
      else drag = null;
      setTimeout(function () { suppressClick = false; }, 0);
    }

    root.querySelectorAll(".track__item").forEach(function (item) {
      item.addEventListener("pointerdown", function (event) {
        if (event.button != null && event.button !== 0) return;
        if (event.target && event.target.closest && event.target.closest("a")) return;
        drag = {
          item: item,
          fromId: item.getAttribute("data-session-id"),
          startX: event.clientX,
          startY: event.clientY,
          active: false,
          ghost: null,
          offsetX: 0,
          offsetY: 0
        };
        window.addEventListener("pointermove", onPointerMove, true);
        window.addEventListener("pointerup", onPointerUp, true);
        window.addEventListener("pointercancel", onPointerUp, true);
      });
    });

    root.querySelectorAll("[data-open-session]").forEach(function (button) {
      button.addEventListener("click", function (event) {
        if (suppressClick) {
          event.preventDefault();
          event.stopPropagation();
          return;
        }
        openSessionDetail(root, role, state, here, button, openRef);
      });
    });
  }

  function bindTrackClicks(root, role, state, here, openId) {
    var openRef = { id: openId };
    root.querySelectorAll("[data-open-session]").forEach(function (button) {
      button.addEventListener("click", function () {
        openSessionDetail(root, role, state, here, button, openRef);
      });
    });
  }

  function render(keepOpenId) {
    var root = document.getElementById("roadmap-root");
    if (!root) return;
    var role = document.body.classList.contains("sample--teacher") ? "teacher" : (document.body.classList.contains("sample--admin") ? "admin" : "parent");
    var canSort = role === "admin";
    var state = loadState();
    var next = find(Number(state.session) + 1);
    var here = fileName();
    var openLesson = null;
    if (keepOpenId) {
      sessions.forEach(function (s) { if (s.id === String(keepOpenId)) openLesson = s; });
    }
    if (!openLesson) openLesson = find(state.session) || sessions[0];
    var openN = openLesson ? openLesson.n : state.session;
    var openId = openLesson ? openLesson.id : String(state.session);

    if (canSort) syncAdminSelect();

    var html = "";
    html += '<p class="today-signal"><span class="today-signal__dot" aria-hidden="true"></span> ' + esc(parentSentence(state)) + "</p>";
    html += next
      ? '<p class="next-session">Next: Session ' + next.n + " — " + esc(displayName(next, role === "parent" ? "parent" : role)) + ".</p>"
      : '<p class="next-session">This is the last session in Basic Course 5–8.</p>';
    if (role === "teacher") {
      html += '<p class="assign-note">Today you teach only the assigned session: session ' + state.session + ". Opening another session shows its note. It does not change today’s lesson.</p>";
    }
    if (canSort) {
      html += '<p class="track-hint">Drag within Active to reorder. Drag between Active and Inactive to swap (Active always stays 12). Parent and teacher see only Active.</p>';
      html += '<p class="pool-label">Active · Course 1 (12)</p>';
    }
    html += '<ol class="track track--twelve' + (canSort ? " track--sortable" : "") + '" data-pool="active" aria-label="' + (canSort ? "Active sessions. Drag to reorder or swap with inactive." : "Sessions 1 to 12") + '">';
    sessions.forEach(function (s) {
      html += cardHtml(s, role, state, openN, false);
    });
    html += "</ol>";
    if (canSort) {
      html += '<p class="pool-label">Inactive · Course 2 (12)</p>';
      html += '<ol class="track track--twelve track--sortable track--inactive" data-pool="inactive" aria-label="Inactive sessions. Drag onto Active to swap in.">';
      inactive.forEach(function (s) {
        html += cardHtml(s, role, state, openN, true);
      });
      html += "</ol>";
    }
    html += '<div data-session-detail>' + detailHtml(find(openN), role, state.session, here) + "</div>";
    root.innerHTML = html;
    if (canSort) bindAdminSort(root, role, state, here, openId);
    else bindTrackClicks(root, role, state, here, openId);
  }

  function bindAfterClass() {
    document.querySelectorAll(".after-class").forEach(function (block) {
      var form = block.querySelector("form");
      var file = block.querySelector('input[type="file"]');
      var preview = block.querySelector(".after-class__preview");
      var status = block.querySelector(".after-class__status");
      if (file && preview) {
        file.addEventListener("change", function () {
          var pic = file.files && file.files[0];
          if (!pic) {
            preview.hidden = true;
            preview.removeAttribute("src");
            return;
          }
          var reader = new FileReader();
          reader.onload = function () {
            preview.src = reader.result;
            preview.alt = "Preview of the photo for this note";
            preview.hidden = false;
          };
          reader.readAsDataURL(pic);
        });
      }
      if (form) {
        form.addEventListener("submit", function (event) {
          event.preventDefault();
          if (status) status.textContent = "Sample only. Nothing was saved, and the photo was not uploaded.";
        });
      }
    });
  }

  function start() {
    render();
    bindAfterClass();
  }

  Object.defineProperty(window, "ATH_SESSIONS", {
    get: function () { return sessions; },
    configurable: true
  });
  window.ATH_parentSentence = parentSentence;
  window.ATH_exampleHtml = function (n) { return exampleHtml(find(n)); };
  window.ATH_renderRoadmap = render;
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start);
  else start();
})();
