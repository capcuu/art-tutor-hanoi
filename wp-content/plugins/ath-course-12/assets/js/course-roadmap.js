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

  // Kids course A1–A12, from the 5–8 curriculum. Pencil basic 1 stays in course1.
  var KIDS_LESSONS =   [
    {
      "id": "a1",
      "name": "A1 Skill check",
      "nameVi": "Kiểm tra kỹ năng",
      "goal": "Bảng đánh giá dựa theo kĩ năng: 3 sao / Tốt- khá- chưa tốt.",
      "done": "Chấm theo PhieuDanhGia; Gửi phụ huynh; Gợi ý chương trình theo năng lực",
      "prepare": [
        "Cho HV vẽ tĩnh vật (Dựng hình bằng chì và tô màu): GV hướng dẫn bố cục cơ bản; vẽ hình bao; từ hình bao vẽ chi tiết ~15p rồi GV sửa; HV chọn sáp hoặc chì màu tô tự do.",
        "Cuối buổi nhận xét: cầm bút, nét, chủ động, quan sát, sáng tạo màu."
      ],
      "steps": [
        {
          "summary": "Cho HV vẽ tĩnh vật (Dựng hình bằng chì và tô màu): GV hướng dẫn bố cục cơ bản; vẽ hình bao; từ hình bao vẽ chi tiết ~15p rồi GV sửa; HV chọn sáp hoặc chì màu tô tự do.",
          "body": "Cho HV vẽ tĩnh vật (Dựng hình bằng chì và tô màu): GV hướng dẫn bố cục cơ bản; vẽ hình bao; từ hình bao vẽ chi tiết ~15p rồi GV sửa; HV chọn sáp hoặc chì màu tô tự do."
        },
        {
          "summary": "Cuối buổi nhận xét: cầm bút, nét, chủ động, quan sát, sáng tạo màu.",
          "body": "Cuối buổi nhận xét: cầm bút, nét, chủ động, quan sát, sáng tạo màu."
        }
      ],
      "evalLines": [
        "Chấm theo PhieuDanhGia",
        "Gửi phụ huynh",
        "Gợi ý chương trình theo năng lực"
      ]
    },
    {
      "id": "a2",
      "name": "A2 Observation",
      "nameVi": "Quan sát",
      "goal": "1. Tập trung quan sát để đọc thông tin. 2. Nhận xét phân biệt đặc điểm các vật.",
      "done": "Bổ trợ; Nét tĩnh vật táo; Lên màu",
      "prepare": [
        "Bài bổ trợ tìm điểm khác nhau (Spot12Differences).",
        "Hoàn thành tĩnh vật nhiều quả táo; sau đó có thể vẽ tự do.",
        "Note: 2 HV thì 1 táo / 1 cà chua."
      ],
      "steps": [
        {
          "summary": "Bài bổ trợ tìm điểm khác nhau (Spot12Differences).",
          "body": "Bài bổ trợ tìm điểm khác nhau (Spot12Differences)."
        },
        {
          "summary": "Hoàn thành tĩnh vật nhiều quả táo; sau đó có thể vẽ tự do.",
          "body": "Hoàn thành tĩnh vật nhiều quả táo; sau đó có thể vẽ tự do."
        },
        {
          "summary": "Note: 2 HV thì 1 táo / 1 cà chua.",
          "body": "Note: 2 HV thì 1 táo / 1 cà chua."
        }
      ],
      "evalLines": [
        "Bổ trợ",
        "Nét tĩnh vật táo",
        "Lên màu"
      ]
    },
    {
      "id": "a3",
      "name": "A3 Tool handling",
      "nameVi": "Kiểm soát bút",
      "goal": "Làm quen cách kiểm soát bút",
      "done": "Bổ trợ; Nét chép hình; Lên màu",
      "prepare": [
        "Bổ trợ đường thẳng/cong/zigzag (03_01.png).",
        "Chép hình line cơ bản (nhân vật hoặc theo PH).",
        "Cuối buổi tô màu; HV yếu có thể trace."
      ],
      "steps": [
        {
          "summary": "Bổ trợ đường thẳng/cong/zigzag (03_01.png).",
          "body": "Bổ trợ đường thẳng/cong/zigzag (03_01.png)."
        },
        {
          "summary": "Chép hình line cơ bản (nhân vật hoặc theo PH).",
          "body": "Chép hình line cơ bản (nhân vật hoặc theo PH)."
        },
        {
          "summary": "Cuối buổi tô màu; HV yếu có thể trace.",
          "body": "Cuối buổi tô màu; HV yếu có thể trace."
        }
      ],
      "evalLines": [
        "Bổ trợ",
        "Nét chép hình",
        "Lên màu"
      ]
    },
    {
      "id": "a4",
      "name": "A4 Construction",
      "nameVi": "Dựng hình",
      "goal": "Làm quen quan sát dựng hình từ đường bao / hình cơ bản.",
      "done": "Bổ trợ; Dựng hình; Tô ≥50%",
      "prepare": [
        "Giới thiệu tổng thể→chi tiết.",
        "Step-by-step hoạt hình khối cơ bản hoặc tĩnh vật (04_1/04_2/04_3).",
        "Dựng hình rồi tô tự do.",
        "Chụp các bước đường bao→hoàn thiện."
      ],
      "steps": [
        {
          "summary": "Giới thiệu tổng thể→chi tiết.",
          "body": "Giới thiệu tổng thể→chi tiết."
        },
        {
          "summary": "Step-by-step hoạt hình khối cơ bản hoặc tĩnh vật (04_1/04_2/04_3).",
          "body": "Step-by-step hoạt hình khối cơ bản hoặc tĩnh vật (04_1/04_2/04_3)."
        },
        {
          "summary": "Dựng hình rồi tô tự do.",
          "body": "Dựng hình rồi tô tự do."
        },
        {
          "summary": "Chụp các bước đường bao→hoàn thiện.",
          "body": "Chụp các bước đường bao→hoàn thiện."
        }
      ],
      "evalLines": [
        "Bổ trợ",
        "Dựng hình",
        "Tô ≥50%"
      ]
    },
    {
      "id": "a5",
      "name": "A5 Value scale",
      "nameVi": "Sáng tối",
      "goal": "Làm quen phân tích và kiểm soát sáng tối",
      "done": "Bổ trợ đúng; Tĩnh vật đúng; Đủ 3 khối",
      "prepare": [
        "Bổ trợ value 1 màu tăng mật độ (05_01.png).",
        "Tĩnh vật sáng tối rõ với 3 khối (05_02.png); có thể B&W mẫu.",
        "Xong nhanh → vẽ tự do vẫn giữ value."
      ],
      "steps": [
        {
          "summary": "Bổ trợ value 1 màu tăng mật độ (05_01.png).",
          "body": "Bổ trợ value 1 màu tăng mật độ (05_01.png)."
        },
        {
          "summary": "Tĩnh vật sáng tối rõ với 3 khối (05_02.png); có thể B&W mẫu.",
          "body": "Tĩnh vật sáng tối rõ với 3 khối (05_02.png); có thể B&W mẫu."
        },
        {
          "summary": "Xong nhanh → vẽ tự do vẫn giữ value.",
          "body": "Xong nhanh → vẽ tự do vẫn giữ value."
        }
      ],
      "evalLines": [
        "Bổ trợ đúng",
        "Tĩnh vật đúng",
        "Đủ 3 khối"
      ]
    },
    {
      "id": "a6",
      "name": "A6 Color wheel",
      "nameVi": "Vòng tròn màu",
      "goal": "Làm quen vòng tròn màu và quan hệ màu sắc.",
      "done": "Bổ trợ đúng thứ tự; Vòng tròn màu; Photo of the drawing",
      "prepare": [
        "Sắp xếp 12 mảnh màu (06.png → 06_0.png).",
        "Trộn/tô vòng 12 màu; nhanh thì colorwheel 3 lớp (06_01/06_02)."
      ],
      "steps": [
        {
          "summary": "Sắp xếp 12 mảnh màu (06.png → 06_0.png).",
          "body": "Sắp xếp 12 mảnh màu (06.png → 06_0.png)."
        },
        {
          "summary": "Trộn/tô vòng 12 màu; nhanh thì colorwheel 3 lớp (06_01/06_02).",
          "body": "Trộn/tô vòng 12 màu; nhanh thì colorwheel 3 lớp (06_01/06_02)."
        }
      ],
      "evalLines": [
        "Bổ trợ đúng thứ tự",
        "Vòng tròn màu",
        "Photo of the drawing"
      ]
    },
    {
      "id": "a7",
      "name": "A7 Warm and cool",
      "nameVi": "Màu nóng lạnh",
      "goal": "Làm quen khái niệm màu nóng lạnh.",
      "done": "Phân loại đúng; 1 bài nóng/lạnh; Đủ 2 bài",
      "prepare": [
        "Phân loại phiếu màu nóng/lạnh (7_1.png).",
        "Vẽ/tô tĩnh vật hoặc tự do chỉ nóng hoặc chỉ lạnh; nhanh làm đủ 2 bài."
      ],
      "steps": [
        {
          "summary": "Phân loại phiếu màu nóng/lạnh (7_1.png).",
          "body": "Phân loại phiếu màu nóng/lạnh (7_1.png)."
        },
        {
          "summary": "Vẽ/tô tĩnh vật hoặc tự do chỉ nóng hoặc chỉ lạnh; nhanh làm đủ 2 bài.",
          "body": "Vẽ/tô tĩnh vật hoặc tự do chỉ nóng hoặc chỉ lạnh; nhanh làm đủ 2 bài."
        }
      ],
      "evalLines": [
        "Phân loại đúng",
        "1 bài nóng/lạnh",
        "Đủ 2 bài"
      ]
    },
    {
      "id": "a8",
      "name": "A8 Colour schemes",
      "nameVi": "Phối màu",
      "goal": "Làm quen phương pháp phối màu",
      "done": "Chọn đúng bộ màu; Chọn màu tranh đúng; Hoàn thành tranh",
      "prepare": [
        "Bổ trợ bộ màu bổ túc / đồng tông / bộ 3 (8_1.png).",
        "1 tranh với 1 bộ màu; có thể chép Paul Klee."
      ],
      "steps": [
        {
          "summary": "Bổ trợ bộ màu bổ túc / đồng tông / bộ 3 (8_1.png).",
          "body": "Bổ trợ bộ màu bổ túc / đồng tông / bộ 3 (8_1.png)."
        },
        {
          "summary": "1 tranh với 1 bộ màu; có thể chép Paul Klee.",
          "body": "1 tranh với 1 bộ màu; có thể chép Paul Klee."
        }
      ],
      "evalLines": [
        "Chọn đúng bộ màu",
        "Chọn màu tranh đúng",
        "Hoàn thành tranh"
      ]
    },
    {
      "id": "a9",
      "name": "A9 Colour blocks",
      "nameVi": "Block màu",
      "goal": "Làm quen tổ chức hình và đặt mảng màu.",
      "done": "Tô đúng màu bổ trợ; Chia block; Tô kín",
      "prepare": [
        "Bổ trợ tô block theo mẫu (9_1.png, 9.png).",
        "Tranh: chia block → tô block → chi tiết."
      ],
      "steps": [
        {
          "summary": "Bổ trợ tô block theo mẫu (9_1.png, 9.png).",
          "body": "Bổ trợ tô block theo mẫu (9_1.png, 9.png)."
        },
        {
          "summary": "Tranh: chia block → tô block → chi tiết.",
          "body": "Tranh: chia block → tô block → chi tiết."
        }
      ],
      "evalLines": [
        "Tô đúng màu bổ trợ",
        "Chia block",
        "Tô kín"
      ]
    },
    {
      "id": "a10",
      "name": "A10 Focal point",
      "nameVi": "Điểm nhấn",
      "goal": "Làm quen tạo điểm thu hút bằng nhấn tương phản",
      "done": "Có focal point; Nhiều loại tương phản; Hoàn thành",
      "prepare": [
        "Ví dụ contrast / isolation / detail (10_1.png).",
        "HV vẽ bố cục; GV sửa tăng điểm nhấn; chụp trước/sau.",
        "Tự do cũng được.",
        "Không quá nhiều điểm thu hút."
      ],
      "steps": [
        {
          "summary": "Ví dụ contrast / isolation / detail (10_1.png).",
          "body": "Ví dụ contrast / isolation / detail (10_1.png)."
        },
        {
          "summary": "HV vẽ bố cục; GV sửa tăng điểm nhấn; chụp trước/sau.",
          "body": "HV vẽ bố cục; GV sửa tăng điểm nhấn; chụp trước/sau."
        },
        {
          "summary": "Tự do cũng được.",
          "body": "Tự do cũng được."
        },
        {
          "summary": "Không quá nhiều điểm thu hút.",
          "body": "Không quá nhiều điểm thu hút."
        }
      ],
      "evalLines": [
        "Có focal point",
        "Nhiều loại tương phản",
        "Hoàn thành"
      ]
    },
    {
      "id": "a11",
      "name": "A11 Mini project",
      "nameVi": "Mini project",
      "goal": "Ôn tất cả kĩ năng đã học và làm tác phẩm",
      "done": "PhieuDanhGia so với buổi 1; Chụp quá trình; Trao đổi PH",
      "prepare": [
        "Sáng tạo A3: môi trường / văn hóa / kỷ niệm / hòa bình.",
        "Hỏi HV → gợi ý bố cục → phác thảo → chép → hoàn thiện.",
        "Chụp phác thảo → block → hoàn thiện.",
        "Có thể 1–2 buổi."
      ],
      "steps": [
        {
          "summary": "Sáng tạo A3: môi trường / văn hóa / kỷ niệm / hòa bình.",
          "body": "Sáng tạo A3: môi trường / văn hóa / kỷ niệm / hòa bình."
        },
        {
          "summary": "Hỏi HV → gợi ý bố cục → phác thảo → chép → hoàn thiện.",
          "body": "Hỏi HV → gợi ý bố cục → phác thảo → chép → hoàn thiện."
        },
        {
          "summary": "Chụp phác thảo → block → hoàn thiện.",
          "body": "Chụp phác thảo → block → hoàn thiện."
        },
        {
          "summary": "Có thể 1–2 buổi.",
          "body": "Có thể 1–2 buổi."
        }
      ],
      "evalLines": [
        "PhieuDanhGia so với buổi 1",
        "Chụp quá trình",
        "Trao đổi PH"
      ]
    },
    {
      "id": "a12",
      "name": "A12 Free theme drawing",
      "nameVi": "Vẽ chủ đề tự do",
      "goal": "HV chọn chủ đề tự do và hoàn thành một bài vẽ.",
      "done": "Hoàn thành bài chủ đề tự do; Chụp + gửi nhận xét PH; Note for the parent",
      "prepare": [
        "HV chọn chủ đề tự do.",
        "GV hỗ trợ bố cục, chất liệu và hoàn thiện trong buổi."
      ],
      "steps": [
        {
          "summary": "HV chọn chủ đề tự do.",
          "body": "HV chọn chủ đề tự do."
        },
        {
          "summary": "GV hỗ trợ bố cục, chất liệu và hoàn thiện trong buổi.",
          "body": "GV hỗ trợ bố cục, chất liệu và hoàn thiện trong buổi."
        }
      ],
      "evalLines": [
        "Hoàn thành bài chủ đề tự do",
        "Chụp + gửi nhận xét PH",
        "Note for the parent"
      ]
    }
  ];
  var KIDS_BY_ID = {};
  KIDS_LESSONS.forEach(function (row) { KIDS_BY_ID[row.id] = row; });
  var course2 = KIDS_LESSONS.map(function (row) {
    return {
      id: row.id,
      name: row.name,
      nameVi: row.nameVi,
      goal: row.goal,
      done: row.done,
      examples: []
    };
  });

  // Demo cards belong to exactly one course. Course 1 (ids 1–12) is pencil basic 1.
  // Course 2 (ids a1–a12) is the kids bank.
  course1.forEach(function (lesson) { lesson.course = "pencil-basic-1"; });
  course2.forEach(function (lesson) { lesson.course = "kids"; });

  var DEFAULT_TEMPLATES = course1.concat(course2);
  var templates = [];
  var catalog = {};
  var editingBankId = null;
  var viewingBankId = null;
  var bankPoolOpen = false;
  var suppressUiClick = false;

  var cfg = window.ATH_COURSE_12 || {};
  var storagePrefix = cfg.storagePrefix || "ath-sample-suki-";
  var POOL_KEY = storagePrefix + "pools-v3";
  var ORDER_KEY = storagePrefix + "order";
  var SESSION_KEY = storagePrefix + "session";
  var BANK_KEY = storagePrefix + "bank-v1";
  var BANK_SORT_KEY = storagePrefix + "bank-sort";
  var BANK_FILTER_KEY = storagePrefix + "bank-course-filter";
  var GUIDE_KEY = storagePrefix + "guides-v1";
  var uid = 0;
  function nextId(prefix) {
    uid += 1;
    return prefix + "-" + Date.now().toString(36) + "-" + uid;
  }

  function cloneLesson(lesson) {
    return JSON.parse(JSON.stringify(lesson));
  }

  function rebuildCatalog() {
    catalog = {};
    templates.forEach(function (s) { catalog[s.id] = s; });
  }

  /**
   * Fix mojibake caused by corrupted `localStorage` payloads.
   *
   * Old data may contain literal sequences like `u00e1`, `u2014`, `u1ec3` where the
   * backslash was lost. We convert `uXXXX` → the corresponding unicode char.
   *
   * @param mixed $v Raw value.
   * @return string Decoded string.
   */
  function decodeMojibakeUnicode($v) {
    return String($v || "").replace(/u([0-9a-fA-F]{4})/g, function (_, hex) {
      var code = parseInt(hex, 16);
      if (!code) return _;
      try {
        return String.fromCharCode(code);
      } catch (e) {
        return _;
      }
    });
  }

  function decodeGuidePayload(guide) {
    if (!guide || typeof guide !== "object") return guide;
    var out = {};
    if (guide.title != null) out.title = decodeMojibakeUnicode(guide.title);
    if (guide.goal != null) out.goal = decodeMojibakeUnicode(guide.goal);
    if (guide.done != null) out.done = decodeMojibakeUnicode(guide.done);
    if (guide.unfinished != null) out.unfinished = decodeMojibakeUnicode(guide.unfinished);
    if (Array.isArray(guide.prepare)) {
      out.prepare = guide.prepare.map(function (item) {
        return decodeMojibakeUnicode(item);
      }).filter(Boolean);
    }
    if (Array.isArray(guide.examples)) {
      out.examples = guide.examples.filter(function (img) { return img && img.src; });
    }
    if (Array.isArray(guide.steps)) {
      out.steps = guide.steps.map(function (step) {
        if (!step || typeof step !== "object") return step;
        return Object.assign({}, step, {
          summary: decodeMojibakeUnicode(step.summary || ""),
          body: decodeMojibakeUnicode(step.body || "")
        });
      });
    }
    if (guide.video != null) out.video = guide.video || "";
    if (guide.tip != null) out.tip = decodeMojibakeUnicode(guide.tip || "");
    return out;
  }

  function overlayGuide(id, raw) {
    if (!raw || typeof raw !== "object") return;
    var decoded = decodeGuidePayload(raw);
    var base = defaultGuides[id];
    if (!base) {
      defaultGuides[id] = decoded;
      return;
    }
    var next = Object.assign({}, base, decoded);
    if (!decoded.prepare || !decoded.prepare.length) next.prepare = base.prepare;
    if (!decoded.examples || !decoded.examples.length) next.examples = base.examples;
    if (!guideHasSteps(decoded)) next.steps = base.steps;
    defaultGuides[id] = next;
  }

  var COURSES = [
    { id: "kids", name: "kids" },
    { id: "pencil-basic-1", name: "pencil basic 1" }
  ];
  var bankSort = "course";
  var bankCourseFilter = "";

  function courseName(courseId) {
    var i;
    for (i = 0; i < COURSES.length; i++) {
      if (COURSES[i].id === courseId) return COURSES[i].name;
    }
    return "kids";
  }

  function normalizeCourse(raw, lessonId) {
    var value = String(raw || "").trim();
    var lower = value.toLowerCase();
    var i;
    for (i = 0; i < COURSES.length; i++) {
      if (value === COURSES[i].id || lower === COURSES[i].name) return COURSES[i].id;
    }
    var id = String(lessonId || "");
    if (id.indexOf("c2-") === 0 || /^a\d+$/.test(id)) return "kids";
    if (/^\d+$/.test(id)) return "pencil-basic-1";
    return "kids";
  }

  // Plain lesson ids. Kids a1–a12 count as 1–12. The course stays on the card, not in the id.
  function lessonNumberInCourse(courseId, lessonId) {
    var id = String(lessonId || "");
    if (/^\d+$/.test(id)) return parseInt(id, 10);
    var kids = /^a(\d+)$/.exec(id);
    if (courseId === "kids" && kids) return parseInt(kids[1], 10);
    var prefixed = /^Course\d{3,}(\d{3,})$/.exec(id);
    if (prefixed) return parseInt(prefixed[1], 10);
    return 0;
  }

  function nextLessonId(courseId) {
    var course = normalizeCourse(courseId, "");
    var used = {};
    var max = 0;
    templates.forEach(function (t) {
      used[String(t.id)] = true;
      if (normalizeCourse(t.course, t.id) !== course) return;
      var n = lessonNumberInCourse(course, t.id);
      if (n > max) max = n;
    });
    var next = max + 1;
    while (used[String(next)]) next += 1;
    return String(next);
  }

  function loadBankSort() {
    try {
      var saved = localStorage.getItem(BANK_SORT_KEY);
      if (saved === "abc" || saved === "course") bankSort = saved;
    } catch (err) {}
  }

  function saveBankSort(next) {
    bankSort = next === "abc" ? "abc" : "course";
    try { localStorage.setItem(BANK_SORT_KEY, bankSort); } catch (err) {}
  }

  function loadBankCourseFilter() {
    bankCourseFilter = "";
    try {
      var saved = localStorage.getItem(BANK_FILTER_KEY) || "";
      var i;
      for (i = 0; i < COURSES.length; i++) {
        if (COURSES[i].id === saved) bankCourseFilter = saved;
      }
    } catch (err) {}
  }

  function saveBankCourseFilter(next) {
    bankCourseFilter = "";
    var i;
    for (i = 0; i < COURSES.length; i++) {
      if (COURSES[i].id === next) bankCourseFilter = next;
    }
    try { localStorage.setItem(BANK_FILTER_KEY, bankCourseFilter); } catch (err) {}
  }

  function courseOptionsHtml(selected) {
    var html = "";
    COURSES.forEach(function (course) {
      html += '<option value="' + esc(course.id) + '"' + (course.id === selected ? " selected" : "") + ">" + esc(course.name) + "</option>";
    });
    return html;
  }

  function normalizeLesson(raw) {
    if (!raw || !raw.id) return null;
    return {
      id: String(raw.id),
      name: String(raw.name || "Untitled"),
      nameVi: decodeMojibakeUnicode(String(raw.nameVi || "")),
      goal: decodeMojibakeUnicode(String(raw.goal || "")),
      done: decodeMojibakeUnicode(String(raw.done || "")),
      examples: Array.isArray(raw.examples)
        ? raw.examples.map(function (ex) {
          if (!ex || typeof ex !== "object") return ex;
          return Object.assign({}, ex, { alt: decodeMojibakeUnicode(ex.alt || "") });
        })
        : [],
      course: normalizeCourse(raw.course, raw.id)
    };
  }

  function saveBank() {
    try {
      localStorage.setItem(BANK_KEY, JSON.stringify({
        v: 4,
        templates: templates.map(function (s) {
          return {
            id: s.id,
            name: s.name,
            nameVi: s.nameVi,
            goal: s.goal,
            done: s.done,
            examples: s.examples || [],
            course: normalizeCourse(s.course, s.id)
          };
        })
      }));
    } catch (err) {}
    persistBankToServer();
  }

  function applyBankTemplates(rows) {
    if (!Array.isArray(rows) || !rows.length) return false;
    var next = [];
    var needsSave = false;
    rows.forEach(function (row) {
      if (row && normalizeCourse(row.course, row.id) !== String(row.course || "")) needsSave = true;
      var lesson = normalizeLesson(row);
      if (lesson) next.push(lesson);
    });
    if (!next.length) return false;
    templates = next;
    rebuildCatalog();
    return needsSave ? "stamp" : true;
  }

  function isKidsBankCard(lesson) {
    var id = String(lesson && lesson.id || "");
    if (id.indexOf("c2-") === 0 || /^a\d+$/.test(id)) return true;
    return normalizeCourse(lesson && lesson.course, id) === "kids";
  }

  function kidsBankMatchesCurriculum(list) {
    var have = {};
    list.forEach(function (lesson) {
      var id = String(lesson && lesson.id || "");
      if (/^a\d+$/.test(id)) have[id] = true;
    });
    var i;
    for (i = 0; i < KIDS_LESSONS.length; i++) {
      if (!have[KIDS_LESSONS[i].id]) return false;
    }
    return true;
  }

  function ensureKidsCurriculum() {
    if (kidsBankMatchesCurriculum(templates)) return false;
    var have = {};
    templates.forEach(function (lesson) { have[String(lesson.id)] = true; });
    var added = false;
    course2.forEach(function (lesson) {
      if (have[lesson.id]) return;
      templates.push(cloneLesson(lesson));
      added = true;
    });
    if (!added) return false;
    rebuildCatalog();
    return true;
  }

  function remapRetiredKidsSlots() {
    var changed = false;
    sessions.forEach(function (slot) {
      var match = /^c2-(\d+)$/.exec(String(slot.lessonId || ""));
      if (!match) return;
      slot.lessonId = "a" + String(parseInt(match[1], 10));
      changed = true;
    });
    if (changed) savePools();
  }

  function catalogIsSaved() {
    return !!(window.ATH_COURSE_12 && window.ATH_COURSE_12.catalogSaved);
  }

  function applyCourseNames() {
    var rows = cfg.courses;
    if (!Array.isArray(rows) || !rows.length) return;
    var next = [];
    rows.forEach(function (row) {
      if (!row || !row.id || !row.name) return;
      next.push({ id: String(row.id), name: String(row.name) });
    });
    if (next.length) COURSES = next;
  }

  function loadBank() {
    try {
      var fromServer = (window.ATH_COURSE_12 && window.ATH_COURSE_12.bank) || null;
      if (catalogIsSaved()) {
        var applied = applyBankTemplates(fromServer);
        if (applied) {
          if (applied === "stamp" || ensureKidsCurriculum()) saveBank();
          return;
        }
        templates = DEFAULT_TEMPLATES.map(cloneLesson);
        rebuildCatalog();
        return;
      }
      var serverApplied = applyBankTemplates(fromServer);
      if (serverApplied) {
        if (serverApplied === "stamp" || ensureKidsCurriculum()) saveBank();
        return;
      }
      var stored = JSON.parse(localStorage.getItem(BANK_KEY) || "null");
      if (stored && (stored.v === 3 || stored.v === 4) && Array.isArray(stored.templates) && stored.templates.length) {
        var localApplied = applyBankTemplates(stored.templates);
        if (localApplied) {
          if (localApplied === "stamp" || stored.v !== 4 || ensureKidsCurriculum()) saveBank();
          return;
        }
      }
    } catch (err) {}
    templates = DEFAULT_TEMPLATES.map(cloneLesson);
    rebuildCatalog();
  }

  function resolveRole() {
    if (cfg.role === "teacher" || cfg.role === "admin" || cfg.role === "parent") return cfg.role;
    var section = document.querySelector(".ath-course-12[data-ath-c12-role]");
    if (section) {
      var fromSection = section.getAttribute("data-ath-c12-role");
      if (fromSection === "teacher" || fromSection === "admin" || fromSection === "parent") return fromSection;
    }
    if (document.body.classList.contains("sample--teacher") || document.body.classList.contains("ath-course-12--teacher")) return "teacher";
    if (document.body.classList.contains("sample--admin") || document.body.classList.contains("ath-course-12--admin")) return "admin";
    return "parent";
  }

  // Active slots: { sid, lessonId, artworkId, n }
  var sessions = [];

  var plans = { "1": "teacher-buoi-1.html?v=nav-2", "2": "teacher.html?v=nav-2", "3": "teacher-buoi-3.html?v=nav-2" };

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

  function lessonOf(slot) {
    if (!slot) return null;
    var lesson = catalog[slot.lessonId];
    if (!lesson) return null;
    return {
      id: lesson.id,
      name: lesson.name,
      nameVi: lesson.nameVi,
      goal: lesson.goal,
      done: lesson.done,
      examples: lesson.examples,
      n: slot.n,
      sid: slot.sid,
      artworkId: slot.artworkId,
      lessonId: slot.lessonId,
      course: normalizeCourse(lesson.course, lesson.id)
    };
  }

  function find(n) {
    return sessions.filter(function (s) { return s.n === String(n); }).map(lessonOf)[0] || null;
  }

  function findSlotBySid(sid) {
    for (var i = 0; i < sessions.length; i++) {
      if (sessions[i].sid === String(sid)) return { slot: sessions[i], index: i };
    }
    return null;
  }

  function makeSlot(lessonId, artworkId) {
    return {
      sid: nextId("slot"),
      lessonId: String(lessonId),
      artworkId: artworkId || nextId("art")
    };
  }

  function renumber() {
    sessions.forEach(function (s, i) { s.n = String(i + 1); });
  }

  var activeSaveTimer = 0;
  var todayMigrateSent = false;

  function activePayload() {
    return sessions.map(function (s) {
      return { sid: s.sid, lessonId: s.lessonId, artworkId: s.artworkId };
    });
  }

  function saveHeaders(nonce) {
    var course = window.ATH_COURSE_12 || {};
    return {
      "Content-Type": "application/json",
      "X-WP-Nonce": nonce,
      "X-ATH-C12-Client": String(course.version || "")
    };
  }

  function saveBody(payload) {
    var course = window.ATH_COURSE_12 || {};
    payload.clientVersion = String(course.version || "");
    return JSON.stringify(payload);
  }

  function persistActiveToServer() {
    activeSaveTimer = 0;
    var course = window.ATH_COURSE_12 || {};
    var postId = parseInt(course.postId, 10) || 0;
    var root = course.restUrl || "";
    var nonce = course.restNonce || "";
    if (!postId || !root || !nonce || course.role !== "admin") return;
    if (!sessions.length) return;
    var url = root.replace(/\/?$/, "/") + "ath-course-12/v1/posts/" + postId + "/active";
    try {
      fetch(url, {
        method: "POST",
        credentials: "same-origin",
        keepalive: true,
        headers: saveHeaders(nonce),
        body: saveBody({ active: activePayload() })
      }).then(function (res) {
        if (!res.ok) throw new Error("active-" + res.status);
        return res.json();
      }).then(function (json) {
        if (!json || !Array.isArray(json.active)) return;
        course.active = json.active;
        course.activeSaved = true;
        cfg.active = json.active;
        cfg.activeSaved = true;
      }).catch(function () {});
    } catch (err) {}
  }

  function queueActiveSave() {
    if (activeSaveTimer) clearTimeout(activeSaveTimer);
    activeSaveTimer = setTimeout(persistActiveToServer, 200);
  }

  function savePools() {
    try {
      localStorage.setItem(POOL_KEY, JSON.stringify({
        v: 3,
        active: activePayload()
      }));
    } catch (err) {}
    queueActiveSave();
  }

  function defaultActive() {
    var rows = [];
    course1.forEach(function (lesson) {
      if (lesson && catalog[String(lesson.id)]) rows.push(makeSlot(lesson.id));
    });
    if (rows.length) return rows;
    templates.forEach(function (lesson) {
      if (!lesson || !catalog[String(lesson.id)]) return;
      if (normalizeCourse(lesson.course, lesson.id) === "kids") return;
      rows.push(makeSlot(lesson.id));
    });
    return rows;
  }

  function applyActive(raw) {
    // Keep every known lesson. A missing catalog id must not drop the whole strip.
    if (!Array.isArray(raw) || raw.length < 1) return false;
    var next = [];
    for (var i = 0; i < raw.length; i++) {
      var row = raw[i];
      var lessonId = row && (row.lessonId || row.id);
      if (!lessonId || !catalog[String(lessonId)]) continue;
      next.push({
        sid: (row && row.sid) ? String(row.sid) : nextId("slot"),
        lessonId: String(lessonId),
        artworkId: (row && row.artworkId) ? String(row.artworkId) : nextId("art")
      });
    }
    if (!next.length) return false;
    sessions = next;
    return true;
  }

  function addActiveSlot(lessonId) {
    var id = lessonId ? String(lessonId) : (course1[0] && course1[0].id);
    if (!id || !catalog[id]) return false;
    sessions.push(makeSlot(id));
    renumber();
    savePools();
    return true;
  }

  function loadPools() {
    // Saved post meta wins for every browser. Do not replace it from localStorage.
    if (cfg.activeSaved) {
      if (applyActive(cfg.active)) return;
      sessions = defaultActive();
      return;
    }
    try {
      var stored = JSON.parse(localStorage.getItem(POOL_KEY) || "null");
      if (stored && stored.v === 3 && applyActive(stored.active)) {
        persistActiveToServer();
        return;
      }
      // Migrate older unique-id pools / order lists into slots.
      var legacy = JSON.parse(localStorage.getItem("ath-sample-suki-pools") || "null");
      if (legacy && Array.isArray(legacy.active) && applyActive(legacy.active.map(function (id) {
        return { lessonId: id };
      }))) {
        persistActiveToServer();
        return;
      }
      var order = JSON.parse(localStorage.getItem(ORDER_KEY) || "null");
      if (Array.isArray(order) && order.length >= 1 && applyActive(order.map(function (id) {
        return { lessonId: id };
      }))) {
        persistActiveToServer();
        return;
      }
    } catch (err) {}
    sessions = defaultActive();
  }

  function isContinuePair(a, b) {
    return !!(a && b && a.lessonId === b.lessonId && a.artworkId === b.artworkId);
  }

  function continueMeta(index) {
    var slot = sessions[index];
    var prev = index > 0 ? sessions[index - 1] : null;
    var next = index < sessions.length - 1 ? sessions[index + 1] : null;
    var withPrev = isContinuePair(prev, slot);
    var withNext = isContinuePair(slot, next);
    return {
      continuing: withPrev || withNext,
      start: withNext && !withPrev,
      mid: withPrev && withNext,
      end: withPrev && !withNext,
      laterOfPair: withPrev
    };
  }

  // After a drop that moved/replaced `index`, link same-lesson neighbors into continue.
  function linkWithNeighbors(index) {
    if (index < 0 || index >= sessions.length) return;
    var slot = sessions[index];
    var prev = index > 0 ? sessions[index - 1] : null;
    var next = index < sessions.length - 1 ? sessions[index + 1] : null;
    if (prev && prev.lessonId === slot.lessonId) {
      slot.artworkId = prev.artworkId;
    } else if (next && next.lessonId === slot.lessonId) {
      next.artworkId = slot.artworkId;
    }
  }

  function reorderActive(fromSid, toSid, placeAfter) {
    var from = findSlotBySid(fromSid);
    var to = findSlotBySid(toSid);
    if (!from || !to || from.index === to.index) return false;
    var moved = sessions.splice(from.index, 1)[0];
    var toIndex = to.index;
    if (from.index < to.index) toIndex -= 1;
    var insertAt = placeAfter ? toIndex + 1 : toIndex;
    sessions.splice(insertAt, 0, moved);
    renumber();
    linkWithNeighbors(insertAt);
    savePools();
    return true;
  }

  function swapActive(fromSid, toSid) {
    var from = findSlotBySid(fromSid);
    var to = findSlotBySid(toSid);
    if (!from || !to || from.index === to.index) return false;
    var a = from.index;
    var b = to.index;
    var tmp = sessions[a];
    sessions[a] = sessions[b];
    sessions[b] = tmp;
    renumber();
    var lo = Math.min(a, b);
    var hi = Math.max(a, b);
    for (var i = Math.max(0, lo - 1); i <= Math.min(sessions.length - 1, hi + 1); i++) {
      linkWithNeighbors(i);
    }
    savePools();
    return true;
  }

  function confirmActiveRemove() {
    return window.confirm(uiText("Delete this session?", "Xóa buổi này?"));
  }

  function removeActive(sid, skipConfirm) {
    var hit = findSlotBySid(sid);
    if (!hit) return false;
    if (sessions.length <= 1) return false;
    if (!skipConfirm && !confirmActiveRemove()) return false;
    sessions.splice(hit.index, 1);
    renumber();
    savePools();
    return true;
  }

  function replaceFromBank(toSid, lessonId) {
    var hit = findSlotBySid(toSid);
    if (!hit || !catalog[String(lessonId)]) return false;
    hit.slot.lessonId = String(lessonId);
    hit.slot.artworkId = nextId("art");
    renumber();
    linkWithNeighbors(hit.index);
    savePools();
    return true;
  }

  // Drop BETWEEN from bank: insert a new Active slot (strip can grow).
  function insertFromBank(toSid, lessonId, placeAfter) {
    var hit = findSlotBySid(toSid);
    if (!hit || !catalog[String(lessonId)]) return false;
    var insertAt = placeAfter ? hit.index + 1 : hit.index;
    sessions.splice(insertAt, 0, makeSlot(lessonId));
    renumber();
    linkWithNeighbors(insertAt);
    savePools();
    return true;
  }

  function splitContinue(laterSid) {
    var hit = findSlotBySid(laterSid);
    if (!hit) return false;
    var meta = continueMeta(hit.index);
    if (!meta.laterOfPair) return false;
    hit.slot.artworkId = nextId("art");
    savePools();
    return true;
  }

  function persistTodayToServer(saved) {
    var course = window.ATH_COURSE_12 || {};
    var postId = parseInt(course.postId, 10) || 0;
    var root = course.restUrl || "";
    var nonce = course.restNonce || "";
    if (!postId || !root || !nonce || course.role !== "admin") return;
    var url = root.replace(/\/?$/, "/") + "ath-course-12/v1/posts/" + postId + "/today";
    try {
      fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: saveHeaders(nonce),
        body: saveBody({ today: saved.session, mode: saved.mode })
      }).then(function (res) {
        if (!res.ok) throw new Error("today-" + res.status);
        return res.json();
      }).then(function (json) {
        if (!json) return;
        if (json.today != null) {
          cfg.today = String(json.today);
          course.today = String(json.today);
        }
        if (json.mode) {
          cfg.mode = json.mode === "new" ? "new" : "continue";
          course.mode = cfg.mode;
        }
        course.todaySaved = true;
        cfg.todaySaved = true;
      }).catch(function () {});
    } catch (err) {}
  }

  function setToday(n) {
    var lesson = find(n);
    if (!lesson) return false;
    var prev = Number(n) > 1 ? sessions[Number(n) - 2] : null;
    var slot = sessions[Number(n) - 1];
    var continuing = isContinuePair(prev, slot);
    var saved = { v: 3, mode: continuing ? "continue" : "new", session: String(n) };
    try { localStorage.setItem(SESSION_KEY, JSON.stringify(saved)); } catch (err) {}
    // Mirror into in-memory config so server-provided today stays in sync for this page view.
    cfg.today = saved.session;
    cfg.mode = saved.mode;
    cfg.todaySaved = true;
    persistTodayToServer(saved);
    return true;
  }

  function loadState() {
    var fallbackToday = "2";
    var fallbackMode = cfg.mode === "new" ? "new" : "continue";
    var saved = { mode: fallbackMode, session: fallbackToday };
    var serverToday = (cfg.todaySaved || cfg.today != null) && cfg.today !== "" && cfg.today != null
      ? String(cfg.today)
      : null;
    // Explicit post meta wins; otherwise localStorage; else default session 2.
    if (serverToday && find(serverToday)) {
      saved = { mode: fallbackMode, session: serverToday };
    } else {
      try {
        var stored = JSON.parse(localStorage.getItem(SESSION_KEY) || "null");
        if (stored && find(stored.session)) {
          saved = {
            mode: stored.mode === "new" ? "new" : "continue",
            session: String(stored.session)
          };
          if (!cfg.todaySaved && !todayMigrateSent) {
            todayMigrateSent = true;
            persistTodayToServer(saved);
          }
        }
      } catch (err) { saved = { mode: fallbackMode, session: fallbackToday }; }
    }
    if (!find(saved.session) && sessions[0]) saved.session = String(sessions[0].n || "1");
    // Infer finish vs new from continue grouping when today is the later slot.
    var idx = Number(saved.session) - 1;
    var slot = sessions[idx];
    var prev = idx > 0 ? sessions[idx - 1] : null;
    if (isContinuePair(prev, slot)) saved.mode = "continue";
    else if (saved.mode !== "continue") saved.mode = "new";
    return saved;
  }

  var LANG_KEY = "ath-c12-lang";
  var viewLang = "en";

  function readViewLang() {
    try {
      var saved = localStorage.getItem(LANG_KEY);
      if (saved === "vi" || saved === "en") return saved;
    } catch (err) {}
    return "en";
  }

  function applyViewLang(lang) {
    viewLang = lang === "vi" ? "vi" : "en";
    try { localStorage.setItem(LANG_KEY, viewLang); } catch (err) {}
    document.querySelectorAll(".ath-course-12").forEach(function (section) {
      section.setAttribute("data-ath-lang", viewLang);
    });
    document.querySelectorAll("[data-ath-lang-set]").forEach(function (btn) {
      btn.setAttribute("aria-pressed", btn.getAttribute("data-ath-lang-set") === viewLang ? "true" : "false");
    });
  }

  function ui(en, vi) {
    return '<span class="lang-en">' + esc(en) + '</span> <span class="lang-vi">' + esc(vi) + "</span>";
  }

  function uiText(en, vi) {
    return viewLang === "vi" ? vi : en;
  }

  function displayName(s) {
    var en = String((s && s.name) || "").trim();
    var vi = String((s && s.nameVi) || "").trim();
    if (viewLang === "vi") return vi || en;
    return en || vi;
  }

  function nameHtml(s) {
    var en = String((s && (s.name || s.title)) || "").trim();
    var vi = String((s && s.nameVi) || "").trim();
    if (en && vi && en !== vi) {
      return '<span class="lang-en">' + esc(en) + '</span><span class="lang-vi">' + esc(vi) + "</span>";
    }
    return esc(en || vi);
  }

  function noteLabelHtml(label) {
    if (label === "Done") return ui("Done", "Đã làm");
    if (label === "Worked") return ui("Worked", "Làm tốt");
    if (label === "To practice") return ui("To practice", "Cần luyện");
    if (label === "Next time") return ui("Next time", "Lần sau");
    return esc(label);
  }

  function parentSentence(state) {
    var lesson = find(state.session);
    if (!lesson) return "";
    var idx = Number(state.session) - 1;
    var slot = sessions[idx];
    var prev = idx > 0 ? sessions[idx - 1] : null;
    var continuing = isContinuePair(prev, slot);
    var enLead = continuing ? "Today, finish session " : "Today is session ";
    var viLead = continuing ? "Hôm nay, làm nốt buổi " : "Hôm nay là buổi ";
    var en = enLead + lesson.n + " — " + (lesson.name || lesson.nameVi || "") + ".";
    var vi = viLead + lesson.n + " — " + (lesson.nameVi || lesson.name || "") + ".";
    return (viewLang === "vi" ? vi : en) + (lesson.goal ? " " + lesson.goal : "");
  }

  function parentSentenceHtml(state) {
    var lesson = find(state.session);
    if (!lesson) return "";
    var idx = Number(state.session) - 1;
    var slot = sessions[idx];
    var prev = idx > 0 ? sessions[idx - 1] : null;
    var continuing = isContinuePair(prev, slot);
    var enLead = continuing ? "Today, finish session " : "Today is session ";
    var viLead = continuing ? "Hôm nay, làm nốt buổi " : "Hôm nay là buổi ";
    var html = '<span class="lang-en">' + esc(enLead + lesson.n + " — " + (lesson.name || lesson.nameVi || "") + ".") + "</span>";
    html += '<span class="lang-vi">' + esc(viLead + lesson.n + " — " + (lesson.nameVi || lesson.name || "") + ".") + "</span>";
    if (lesson.goal) html += '<span class="today-goal">' + esc(lesson.goal) + "</span>";
    return html;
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
      html += '<img src="' + img.src + '" alt="' + img.alt + '" width="500" height="375" loading="lazy">';
    });
    html += "<figcaption>" + ui("Example pictures", "Ảnh ví dụ") + "</figcaption></figure>";
    return html;
  }

  function artworkHtml(s) {
    var seed = parseInt(String(s.lessonId || s.id).replace(/\D/g, ""), 10) || 1;
    var start = ((seed - 1) * 2) % artwork.length;
    var picks = [artwork[start], artwork[(start + 1) % artwork.length]];
    var html = '<figure class="session-examples">';
    picks.forEach(function (id) {
      html += '<img src="https://res.cloudinary.com/dmmlu0ebu/image/upload/c_limit,w_600/' + id + '" alt="' + esc(uiText("Suki’s artwork", "Bài vẽ của Suki")) + '" width="500" height="375">';
    });
    html += "<figcaption>" + ui("Suki’s artwork", "Bài vẽ của Suki") + "</figcaption></figure>";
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
    var review = reviews[s.lessonId || s.id];
    if (!review) return "";
    var html = '<section class="parent-eval" aria-label="' + esc(uiText("Teacher’s marks", "Nhận xét của giáo viên")) + '">';
    html += "<h3>" + ui("Teacher’s marks", "Nhận xét của giáo viên") + "</h3><ul class=\"parent-stars\">";
    review.marks.forEach(function (mark) {
      var words = mark.stars === 1 ? uiText("1 star", "1 sao") : uiText(mark.stars + " stars", mark.stars + " sao");
      html += "<li><span>" + esc(mark.label) + '</span><span class="parent-stars__mark" aria-label="' + esc(words) + '">' + starGlyph(mark.stars) + "</span></li>";
    });
    html += '</ul><div class="parent-note"><h3>' + ui("Note for you", "Ghi chú cho bạn") + "</h3>";
    review.note.forEach(function (part) {
      html += "<p><strong>" + noteLabelHtml(part.label) + ".</strong> " + esc(part.text) + "</p>";
    });
    html += "</div></section>";
    return html;
  }

  var AFTER_KEY = storagePrefix + "after-v1";
  var afterClassById = {};

  function reviewComplete(review) {
    if (!review || !review.marks || review.marks.length < 3) return false;
    var i;
    for (i = 0; i < review.marks.length; i++) {
      var stars = Number(review.marks[i] && review.marks[i].stars);
      if (!(stars >= 1 && stars <= 3)) return false;
    }
    return true;
  }

  function persistReviewsToServer() {
    var course = window.ATH_COURSE_12 || {};
    var postId = parseInt(course.postId, 10) || 0;
    var root = course.restUrl || "";
    var nonce = course.restNonce || "";
    if (!postId || !root || !nonce) return;
    var url = root.replace(/\/?$/, "/") + "ath-course-12/v1/posts/" + postId + "/reviews";
    try {
      fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: saveHeaders(nonce),
        body: saveBody({ reviews: afterClassById })
      }).then(function (res) {
        if (!res.ok) throw new Error("reviews-" + res.status);
        return res.json();
      }).then(function (json) {
        if (json && json.reviews && window.ATH_COURSE_12) window.ATH_COURSE_12.reviews = json.reviews;
      }).catch(function () {});
    } catch (err) {}
  }

  function applyServerReviews(fromServer) {
    if (!fromServer || typeof fromServer !== "object" || Array.isArray(fromServer)) return;
    Object.keys(fromServer).forEach(function (id) {
      if (reviewComplete(fromServer[id])) afterClassById[id] = fromServer[id];
    });
  }

  function loadAfterClass() {
    afterClassById = {};
    Object.keys(reviews).forEach(function (id) {
      if (reviewComplete(reviews[id])) afterClassById[id] = JSON.parse(JSON.stringify(reviews[id]));
    });
    var fromServer = (window.ATH_COURSE_12 && window.ATH_COURSE_12.reviews) || null;
    var reviewsSaved = !!(window.ATH_COURSE_12 && window.ATH_COURSE_12.reviewsSaved);
    if (reviewsSaved) {
      applyServerReviews(fromServer);
      return;
    }
    try {
      var stored = JSON.parse(localStorage.getItem(AFTER_KEY) || "null");
      if (stored && stored.v === 1 && stored.reviews && typeof stored.reviews === "object") {
        Object.keys(stored.reviews).forEach(function (id) {
          if (reviewComplete(stored.reviews[id])) afterClassById[id] = stored.reviews[id];
        });
      }
    } catch (err) {}
    applyServerReviews(fromServer);
  }

  function saveAfterClass() {
    try {
      localStorage.setItem(AFTER_KEY, JSON.stringify({ v: 1, reviews: afterClassById }));
    } catch (err) {}
    persistReviewsToServer();
  }

  function afterClassCriteria(lesson) {
    var kid = KIDS_BY_ID[String(lesson && (lesson.lessonId || lesson.id) || "")];
    if (kid && kid.evalLines && kid.evalLines.length >= 3) {
      return kid.evalLines.slice(0, 3).map(function (line, i) {
        return (i + 1) + ". " + line;
      });
    }
    var name = (lesson && lesson.name) || "this session";
    return [
      "1. Looked at " + name,
      "2. Drew " + name,
      "3. Finished " + name
    ];
  }

  function noteText(review, label) {
    if (!review || !review.note) return "";
    var i;
    for (i = 0; i < review.note.length; i++) {
      if (review.note[i] && review.note[i].label === label) return review.note[i].text || "";
    }
    return "";
  }

  function starRadios(name, selected) {
    var html = "";
    [1, 2, 3].forEach(function (n) {
      var words = n === 1 ? uiText("1 star", "1 sao") : uiText(n + " stars", n + " sao");
      html += '<label><input type="radio" name="' + name + '" value="' + n + '"' + (Number(selected) === n ? " checked" : "") + ' aria-label="' + esc(words) + '"><span aria-hidden="true">' + starGlyph(n) + "</span></label>";
    });
    return html;
  }

  function afterClassReadHtml(lesson) {
    var id = String(lesson.lessonId || lesson.id);
    var review = afterClassById[id];
    if (!reviewComplete(review)) return "";
    var html = '<section class="after-class after-class--saved" aria-label="' + esc(uiText("After class", "Sau buổi học")) + '">';
    html += "<h2>" + ui("After class", "Sau buổi học") + "</h2>";
    html += '<ul class="parent-stars">';
    review.marks.forEach(function (mark) {
      var stars = Number(mark.stars);
      var words = stars === 1 ? uiText("1 star", "1 sao") : uiText(stars + " stars", stars + " sao");
      html += "<li><span>" + esc(mark.label) + '</span><span class="parent-stars__mark" aria-label="' + esc(words) + '">' + starGlyph(stars) + "</span></li>";
    });
    html += "</ul>";
    if (review.note && review.note.length) {
      html += '<div class="parent-note">';
      review.note.forEach(function (part) {
        if (!part || !String(part.text || "").trim()) return;
        html += "<p><strong>" + noteLabelHtml(part.label) + ".</strong> " + esc(part.text) + "</p>";
      });
      html += "</div>";
    }
    html += "</section>";
    return html;
  }

  function afterClassFormHtml(lesson) {
    var id = String(lesson.lessonId || lesson.id);
    var saved = afterClassById[id];
    var labels = afterClassCriteria(lesson);
    var stars = [0, 0, 0];
    if (saved && saved.marks) {
      saved.marks.forEach(function (mark, i) {
        if (i < 3) {
          if (mark.label) labels[i] = mark.label;
          stars[i] = Number(mark.stars) || 0;
        }
      });
    }
    var html = '<section class="after-class" data-after-lesson="' + esc(id) + '" aria-labelledby="after-class-live">';
    html += '<h2 id="after-class-live">' + ui("After class", "Sau buổi học") + "</h2>";
    html += "<p>" + ui("Mark 1, 2, or 3 stars for each line, then write a short note for the parent. The parent sees this After class note after you save a complete evaluation.", "Chấm 1, 2 hoặc 3 sao cho từng dòng, rồi viết ghi chú ngắn cho phụ huynh. Phụ huynh thấy ghi chú sau buổi học khi bạn lưu đủ đánh giá.") + "</p>";
    html += '<form class="after-class__form">';
    html += '<fieldset class="after-class__checks"><legend>' + ui("Evaluation", "Đánh giá") + "</legend>";
    ["a", "b", "c"].forEach(function (key, i) {
      html += '<div class="star-row"><p data-mark-label="' + key + '">' + esc(labels[i]) + "</p>";
      html += '<div class="star-pick" role="radiogroup">' + starRadios("mark_" + key, stars[i]) + "</div></div>";
    });
    html += "</fieldset>";
    html += '<label>' + ui("What is done", "Đã làm được") + '<input type="text" name="done" value="' + esc(noteText(saved, "Done")) + '" placeholder="' + esc(uiText("What the child finished", "Việc học viên đã làm xong")) + '"></label>';
    html += '<label>' + ui("What worked", "Làm tốt") + '<input type="text" name="strength" value="' + esc(noteText(saved, "Worked")) + '" placeholder="' + esc(uiText("What went well", "Điều đã làm tốt")) + '"></label>';
    html += '<label>' + ui("What to fix", "Cần sửa") + '<input type="text" name="fix" value="' + esc(noteText(saved, "To practice")) + '" placeholder="' + esc(uiText("What to practice", "Điều cần luyện")) + '"></label>';
    html += '<label>' + ui("Next time", "Lần sau") + '<input type="text" name="next" value="' + esc(noteText(saved, "Next time")) + '" placeholder="' + esc(uiText("What to do next time", "Việc làm lần sau")) + '"></label>';
    html += '<label class="after-class__file">' + ui("Photo of the drawing", "Ảnh bài vẽ") + '<input type="file" accept="image/*" name="photo"></label>';
    html += '<img class="after-class__preview" alt="" hidden>';
    html += '<p class="hint">' + ui("The photo stays on this page. Stars and the note are what the parent sees.", "Ảnh chỉ hiện trên trang này. Phụ huynh thấy sao và ghi chú.") + "</p>";
    html += '<button class="btn" type="submit">' + ui("Save note", "Lưu ghi chú") + "</button>";
    html += '<p class="after-class__status" role="status">' + (reviewComplete(saved) ? esc(uiText("Saved. The parent can see this After class note.", "Đã lưu. Phụ huynh xem được ghi chú sau buổi học.")) : "") + "</p>";
    html += "</form></section>";
    return html;
  }

  // Admin: read-only lesson guide under the strip + non-functional mock edit buttons.
  var defaultGuides = {
    "1": {
      title: "Skill check",
      goal: "The teacher watches how the child holds the pencil, looks, and colors, then names a program that fits.",
      done: "You have seen the pencil grip, the line, and the coloring, and you have named a program that fits.",
      unfinished: "If the color is not done, finish the coloring next time. Do not start Observation while the coloring is still unfinished.",
      prepare: ["A simple still life", "Drawing paper and a pencil", "Crayons or colored pencils"],
      examples: [
        { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/c/c7/Child_engaged_in_drawing_activity_with_adult_guidance_indoors_during_daytime_at_home_-_Flickr_-_nenad53.jpg/500px-Child_engaged_in_drawing_activity_with_adult_guidance_indoors_during_daytime_at_home_-_Flickr_-_nenad53.jpg", alt: "A child drawing while an adult sits beside them" },
        { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/b/b1/Pencil.jpg/500px-Pencil.jpg", alt: "Pencil points" }
      ],
      steps: [
        { summary: "The student draws a still life: pencil for the shapes, then color.", body: "Before class: open this step, try the drawing once yourself, then demonstrate. Put one simple object in front of the child. The child finishes the pencil drawing before any color.", images: [{ src: "https://upload.wikimedia.org/wikipedia/commons/thumb/8/89/Compotier%2C_verre_et_pommes%2C_par_Paul_C%C3%A9zanne.jpg/500px-Compotier%2C_verre_et_pommes%2C_par_Paul_C%C3%A9zanne.jpg", alt: "Still life subject idea" }], video: "" },
        { summary: "Bounding shape.", body: "Draw the largest shape first, so the whole group sits inside one outline. No patterns or shadows yet.", images: [{ src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/2b/Circle%2C_curves_and_straight_line_diagram.png/500px-Circle%2C_curves_and_straight_line_diagram.png", alt: "Bounding shape idea" }], video: "" },
        { summary: "Details, about 15 minutes.", body: "Set a 15-minute timer. The child adds stems, overlaps, and shadows. When time is up, stop, even if the page is not full.", images: [{ src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Child_drawing_age_3_crayon_on_paper.jpg/500px-Child_drawing_age_3_crayon_on_paper.jpg", alt: "Details example" }], video: "" },
        { summary: "The teacher corrects, then the child chooses crayon or colored pencil.", body: "Correct one or two places, usually proportion or the bounding shape. Then offer crayons or colored pencils.", images: [{ src: "https://upload.wikimedia.org/wikipedia/commons/thumb/5/50/Crayons_beside_child_coloring_%28Unsplash%29.jpg/500px-Crayons_beside_child_coloring_%28Unsplash%29.jpg", alt: "Crayons" }], video: "https://www.youtube-nocookie.com/embed/RclxBdiuvOM" }
      ]
    },
    "2": {
      title: "Observation",
      goal: "The child looks closely at each apple, then draws the whole group.",
      done: "The picture shows the whole group of apples, each apple has its own place, and the color is on.",
      unfinished: "Stop at the unfinished step: the bounding shape, each apple, or the color. Next time, finish that step. Do not start session 3.",
      prepare: ["A still life of several apples", "Drawing paper, a pencil, and crayons or colored pencils"],
      examples: [
        { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/8/89/Compotier%2C_verre_et_pommes%2C_par_Paul_C%C3%A9zanne.jpg/500px-Compotier%2C_verre_et_pommes%2C_par_Paul_C%C3%A9zanne.jpg", alt: "A still life of apples" },
        { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/e/ee/Apples.jpg/500px-Apples.jpg", alt: "A group of apples in different colors" }
      ],
      steps: [
        { summary: "Main lesson: a still life of several apples — draw the shapes, then color.", body: "Before class: try the drawing once yourself, then demonstrate. Draw the bounding shape of the whole group first, then each apple, then the color.", images: [{ src: "https://upload.wikimedia.org/wikipedia/commons/thumb/8/89/Compotier%2C_verre_et_pommes%2C_par_Paul_C%C3%A9zanne.jpg/500px-Compotier%2C_verre_et_pommes%2C_par_Paul_C%C3%A9zanne.jpg", alt: "Apple still life" }], video: "https://www.youtube-nocookie.com/embed/DuMwRO9vQuU" },
        { summary: "At the end, send a photo and a note to the parent.", body: "Photograph the apple drawing in even light. The note needs four parts: date and session name; what is finished; one thing that worked and one to fix; next time.", images: [{ src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/77/Child_drawing.jpg/500px-Child_drawing.jpg", alt: "Photo to send" }], video: "" }
      ]
    },
    "3": {
      title: "Pencil control",
      goal: "The child can draw a straight line, a curve, and a zigzag on purpose.",
      done: "The straight line, the curve, and the zigzag are even, and one line drawing has been copied.",
      unfinished: "Stop at the unfinished row of lines, or at the copy that is not done. Next time, finish that step.",
      prepare: ["Drawing paper and a pencil", "A simple line drawing to copy"],
      examples: [
        { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/6/68/Ia_geometric_line_drawing_composed_of_straight_lines%2C_curves%2C_and_loops%2C_drawn_around_a_grid_pattern_of_dots.jpg/500px-Ia_geometric_line_drawing_composed_of_straight_lines%2C_curves%2C_and_loops%2C_drawn_around_a_grid_pattern_of_dots.jpg", alt: "Straight lines, curves, and loops" },
        { src: "https://upload.wikimedia.org/wikipedia/commons/thumb/2/2b/Circle%2C_curves_and_straight_line_diagram.png/500px-Circle%2C_curves_and_straight_line_diagram.png", alt: "A straight line, a curve, and a circle" }
      ],
      steps: [
        { summary: "Warm-up: straight lines, curves, and zigzags.", body: "Three rows on one sheet. The child draws slowly, with an even line, and does not fill the page with color yet.", images: [], video: "https://www.youtube-nocookie.com/embed/q9Y0eVZC1ow" },
        { summary: "Copy a simple line drawing.", body: "The child copies one simple line drawing. Keep the line even.", images: [{ src: "https://upload.wikimedia.org/wikipedia/commons/thumb/6/68/Ia_geometric_line_drawing_composed_of_straight_lines%2C_curves%2C_and_loops%2C_drawn_around_a_grid_pattern_of_dots.jpg/500px-Ia_geometric_line_drawing_composed_of_straight_lines%2C_curves%2C_and_loops%2C_drawn_around_a_grid_pattern_of_dots.jpg", alt: "Line drawing to copy" }], video: "" },
        { summary: "Color only if time is left at the end.", body: "Color is extra. It is not the main lesson.", images: [{ src: "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Child_drawing_age_3_crayon_on_paper.jpg/500px-Child_drawing_age_3_crayon_on_paper.jpg", alt: "Coloring example" }], video: "" }
      ]
    }
  };

  function defaultGuideFor(lesson) {
    var kid = KIDS_BY_ID[String(lesson && (lesson.lessonId || lesson.id) || "")];
    if (kid) {
      return {
        title: kid.name,
        goal: kid.goal,
        done: kid.done,
        unfinished: "",
        prepare: kid.prepare.slice(),
        examples: (lesson && lesson.examples) ? lesson.examples.slice() : [],
        steps: kid.steps.map(function (step) {
          return { summary: step.summary, body: step.body, images: [], video: "" };
        })
      };
    }
    var name = (lesson && lesson.name) || "this session";
    var goal = (lesson && lesson.goal) || ("Draw " + name + ".");
    var done = (lesson && lesson.done) || "";
    var examples = (lesson && lesson.examples) ? lesson.examples.slice() : [];
    return {
      title: name,
      goal: goal,
      done: done,
      unfinished: "",
      prepare: [
        "Drawing paper and a pencil",
        "Crayons or colored pencils",
        "The subject for " + name
      ],
      examples: examples,
      steps: [
        {
          summary: "Look at " + name + ".",
          body: goal,
          images: examples.slice(0, 1),
          video: ""
        },
        {
          summary: "Draw " + name + ", then finish it.",
          body: done || ("Keep the drawing of " + name + " clear, then stop."),
          images: examples.slice(1, 2),
          video: ""
        }
      ]
    };
  }

  var seedGuides = {};
  Object.keys(defaultGuides).forEach(function (id) {
    seedGuides[id] = JSON.parse(JSON.stringify(defaultGuides[id]));
  });

  function guideHasPrepare(guide) {
    return !!(guide && ((guide.prepare && guide.prepare.length) || (guide.examples && guide.examples.length)));
  }

  function guideHasSteps(guide) {
    if (!guide || !guide.steps || !guide.steps.length) return false;
    return guide.steps.some(function (step) {
      return step && (String(step.summary || "").trim() || String(step.body || "").trim());
    });
  }

  function builtinGuide(lesson) {
    var id = String(lesson.lessonId || lesson.id);
    if (seedGuides[id]) return JSON.parse(JSON.stringify(seedGuides[id]));
    return defaultGuideFor(lesson);
  }

  function completeGuide(lesson, stored) {
    var seed = builtinGuide(lesson);
    var guide = Object.assign({}, seed);
    if (stored && typeof stored === "object") {
      Object.keys(stored).forEach(function (key) {
        if (stored[key] != null) guide[key] = stored[key];
      });
    }
    if (!guide.prepare || !guide.prepare.length) guide.prepare = seed.prepare.slice();
    if (!guide.examples || !guide.examples.length) guide.examples = (seed.examples || []).slice();
    if (!guideHasPrepare(guide)) {
      guide.prepare = seed.prepare.slice();
      guide.examples = (seed.examples || []).slice();
    }
    if (!guideHasSteps(guide)) guide.steps = seed.steps.map(function (step) {
      return Object.assign({}, step, { images: (step.images || []).slice() });
    });
    return guide;
  }

  function getGuide(lesson) {
    if (!lesson) return null;
    var id = String(lesson.lessonId || lesson.id);
    var guide = completeGuide(lesson, defaultGuides[id]);
    // Edit shows the session card for title, goal, and done. The saved guide
    // can still hold an older copy of those three. The outside view reads this
    // same object, so a fresh load shows the text that is in the edit form.
    if (lesson.name) guide.title = lesson.name;
    if (lesson.goal) guide.goal = lesson.goal;
    if (lesson.done) guide.done = lesson.done;
    return guide;
  }

  function saveGuides() {
    try {
      localStorage.setItem(GUIDE_KEY, JSON.stringify({ v: 3, guides: defaultGuides }));
    } catch (err) {}
    persistGuidesToServer();
  }

  function persistGuidesToServer() {
    var cfg = window.ATH_COURSE_12 || {};
    var postId = parseInt(cfg.postId, 10) || 0;
    var root = cfg.restUrl || "";
    var nonce = cfg.restNonce || "";
    if (!postId || !root || !nonce || cfg.role !== "admin") return;
    var url = root.replace(/\/?$/, "/") + "ath-course-12/v1/posts/" + postId + "/guides";
    try {
      fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: saveHeaders(nonce),
        body: saveBody({ guides: defaultGuides })
      }).then(function (res) {
        if (!res.ok) throw new Error("guides-" + res.status);
        return res.json();
      }).then(function (json) {
        if (json && json.guides && typeof json.guides === "object") {
          window.ATH_COURSE_12.guides = json.guides;
        }
      }).catch(function () {});
    } catch (err) {}
  }

  function persistBankToServer() {
    var cfg = window.ATH_COURSE_12 || {};
    var postId = parseInt(cfg.postId, 10) || 0;
    var root = cfg.restUrl || "";
    var nonce = cfg.restNonce || "";
    if (!postId || !root || !nonce || cfg.role !== "admin") return;
    var url = root.replace(/\/?$/, "/") + "ath-course-12/v1/posts/" + postId + "/bank";
    try {
      fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: saveHeaders(nonce),
        body: saveBody({ templates: templates })
      }).then(function (res) {
        if (!res.ok) throw new Error("bank-" + res.status);
        return res.json();
      }).then(function (json) {
        if (json && Array.isArray(json.templates)) {
          window.ATH_COURSE_12.bank = json.templates;
        }
      }).catch(function () {});
    } catch (err) {}
  }

  function loadGuides() {
    try {
      // Older saves stored only steps/video/tip. Overlay those keys onto the
      // built-in guide so a missing Prepare list stays visible for teacher and admin.
      // Once the shared catalog is saved, ignore this browser's copy.
      if (!catalogIsSaved()) {
        var stored = JSON.parse(localStorage.getItem(GUIDE_KEY) || "null");
        if (stored && (stored.v === 3) && stored.guides && typeof stored.guides === "object") {
          Object.keys(stored.guides).forEach(function (id) {
            overlayGuide(id, stored.guides[id]);
          });
        }
      }
      var fromServer = (window.ATH_COURSE_12 && window.ATH_COURSE_12.guides) || null;
      if (fromServer && typeof fromServer === "object") {
        Object.keys(fromServer).forEach(function (id) {
          overlayGuide(id, fromServer[id]);
        });
      }
    } catch (err) {}
  }

  function bootPoolsAndGuides() {
    applyCourseNames();
    loadBankSort();
    loadBankCourseFilter();
    loadBank();
    loadGuides();
    loadAfterClass();
    loadPools();
    remapRetiredKidsSlots();
    renumber();
  }

  function bankInUse(lessonId) {
    var id = String(lessonId);
    for (var i = 0; i < sessions.length; i++) {
      if (sessions[i].lessonId === id) return true;
    }
    return false;
  }

  function addBankTemplate(courseId) {
    var requested = courseId === "1" ? "" : courseId;
    var course = normalizeCourse(requested, "");
    var id = nextLessonId(course);
    var lesson = {
      id: id,
      name: "New session",
      nameVi: "Buổi mới",
      goal: "",
      done: "",
      examples: [],
      course: course
    };
    templates.push(lesson);
    catalog[id] = lesson;
    defaultGuides[id] = defaultGuideFor(lesson);
    saveBank();
    saveGuides();
    editingBankId = null;
    viewingBankId = id;
    return id;
  }

  function stripCopySuffix(name) {
    return String(name || "").replace(/\s*\(copy(?:\s+\d+)?\)\s*$/i, "").trim();
  }

  function uniqueBankTitle(base, field) {
    var used = {};
    templates.forEach(function (t) {
      used[String(t[field] || "").trim()] = true;
    });
    var root = stripCopySuffix(base) || String(base || "").trim() || (field === "nameVi" ? "Buổi mới" : "Untitled");
    var candidate = root + " (copy)";
    if (!used[candidate]) return candidate;
    var n = 2;
    while (used[root + " (copy " + n + ")"]) n += 1;
    return root + " (copy " + n + ")";
  }

  function duplicateBankTemplate(lessonId) {
    var id = String(lessonId);
    var source = catalog[id];
    if (!source) return null;
    var newId = nextLessonId(normalizeCourse(source.course, source.id));
    var lesson = cloneLesson(source);
    lesson.id = newId;
    lesson.name = uniqueBankTitle(source.name, "name");
    lesson.nameVi = source.nameVi
      ? uniqueBankTitle(source.nameVi, "nameVi")
      : "";
    var guideSrc = getGuide(source) || defaultGuideFor(source);
    var guide = JSON.parse(JSON.stringify(guideSrc));
    guide.title = lesson.name;
    var insertAt = templates.findIndex(function (t) { return t.id === id; });
    if (insertAt < 0) templates.push(lesson);
    else templates.splice(insertAt + 1, 0, lesson);
    catalog[newId] = lesson;
    defaultGuides[newId] = guide;
    saveBank();
    saveGuides();
    editingBankId = null;
    viewingBankId = newId;
    bankPoolOpen = true;
    return newId;
  }

  function confirmBankDuplicate() {
    return window.confirm(uiText("Duplicate this session?", "Nhân bản buổi này?"));
  }

  function confirmBankDelete() {
    return window.confirm(uiText("Delete this session?", "Xóa buổi này?"));
  }

  function deleteBankTemplate(lessonId, skipConfirm) {
    var id = String(lessonId);
    if (!catalog[id]) return false;
    if (bankInUse(id)) return false;
    if (templates.length <= 1) return false;
    if (!skipConfirm && !confirmBankDelete()) return false;
    templates = templates.filter(function (s) { return s.id !== id; });
    delete catalog[id];
    delete defaultGuides[id];
    saveBank();
    saveGuides();
    if (editingBankId === id) editingBankId = null;
    if (viewingBankId === id) viewingBankId = null;
    return true;
  }

  function cloudinaryConfig() {
    var fromCourse = (window.ATH_COURSE_12 && window.ATH_COURSE_12.cloudinary) || {};
    var fromGlobal = window.ATH_CLOUDINARY || {};
    var cloudName = String(fromCourse.cloudName || fromGlobal.cloudName || "").trim();
    var uploadPreset = String(fromCourse.uploadPreset || fromGlobal.uploadPreset || "").trim();
    var folder = String(fromCourse.folder || fromGlobal.folder || "ath-course-guides").trim();
    if (!cloudName) return null;
    return { cloudName: cloudName, uploadPreset: uploadPreset, folder: folder };
  }

  function slugifySessionCard(text) {
    return String(text || "")
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-+|-+$/g, "")
      .slice(0, 48) || "session";
  }

  function currentSessionCardMeta() {
    var id = String(editingBankId || viewingBankId || "");
    var lesson = id && catalog[id] ? catalog[id] : null;
    var title = lesson ? String(lesson.name || lesson.nameVi || id) : id;
    var titleSlug = slugifySessionCard(title);
    var idSlug = slugifySessionCard(id);
    var folderSlug = id
      ? (titleSlug && titleSlug !== "session" ? titleSlug + "-" + idSlug : idSlug || "session")
      : "misc";
    return { id: id, title: title, folderSlug: folderSlug };
  }

  function readFileAsDataUrl(file) {
    return new Promise(function (resolve, reject) {
      var reader = new FileReader();
      reader.onload = function () { resolve(String(reader.result || "")); };
      reader.onerror = function () { reject(reader.error || new Error("read-failed")); };
      reader.readAsDataURL(file);
    });
  }

  function uploadMediaFile(file, resourceType) {
    var cfg = cloudinaryConfig();
    var type = resourceType === "video" ? "video" : "image";
    if (cfg && cfg.uploadPreset) {
      var card = currentSessionCardMeta();
      var baseFolder = String(cfg.folder || "ATH Course").replace(/\/+$/, "");
      var folder = baseFolder + "/" + card.folderSlug;
      var stem = slugifySessionCard(((file && file.name) || "upload").replace(/\.[^.]+$/, "")) || type;
      var publicId = stem + "-" + Date.now().toString(36);
      var body = new FormData();
      body.append("file", file);
      body.append("upload_preset", cfg.uploadPreset);
      body.append("folder", folder);
      body.append("public_id", publicId);
      return fetch("https://api.cloudinary.com/v1_1/" + encodeURIComponent(cfg.cloudName) + "/" + type + "/upload", {
        method: "POST",
        body: body
      }).then(function (res) {
        if (!res.ok) throw new Error("cloudinary-" + res.status);
        return res.json();
      }).then(function (json) {
        return String(json.secure_url || json.url || "");
      });
    }
    return readFileAsDataUrl(file);
  }

  function stepImageRowHtml(img, opts) {
    img = img || { src: "", alt: "" };
    opts = opts || {};
    var srcName = opts.srcName || "step_image_src";
    var altName = opts.altName || "step_image_alt";
    var html = '<div class="bank-edit-step-image" data-step-image-row' + (opts.prepare ? ' data-prepare-image-row' : '') + '>';
    if (img.src) {
      html += '<img class="bank-edit-thumb" src="' + esc(img.src) + '" alt="' + esc(img.alt || "") + '" width="160" height="120" loading="lazy" data-step-image-preview>';
    } else {
      html += '<img class="bank-edit-thumb" src="" alt="" width="160" height="120" hidden data-step-image-preview>';
    }
    html += '<input type="hidden" name="' + srcName + '" value="' + esc(img.src || "") + '" data-step-image-src>';
    html += '<input type="hidden" name="' + altName + '" value="' + esc(img.alt || "") + '" data-step-image-alt>';
    html += '<div class="bank-edit-media-actions">';
    html += '<label class="btn btn--small btn--ghost bank-edit-file-btn">' + ui("Upload", "Tải lên") + '<input type="file" accept="image/*" data-step-image-file hidden></label>';
    html += '<button type="button" class="btn btn--small btn--ghost" data-remove-step-image="1">' + ui("Delete", "Xóa") + "</button>";
    html += "</div></div>";
    return html;
  }

  function prepareImageRowHtml(img) {
    return stepImageRowHtml(img, { prepare: true, srcName: "example_src", altName: "example_alt" });
  }

  function stepEditorHtml(step, index) {
    step = step || { summary: "", body: "", images: [], video: "" };
    var images = Array.isArray(step.images) ? step.images : [];
    var html = '<fieldset class="bank-edit-step" data-step-row>';
    html += "<legend>" + ui("Step " + (index + 1), "Bước " + (index + 1)) + "</legend>";
    html += '<label>' + ui("Summary", "Tóm tắt") + ' <input name="step_summary" type="text" value="' + esc(step.summary || "") + '"></label>';
    html += '<label>' + ui("Body", "Nội dung") + ' <textarea name="step_body" rows="3">' + esc(step.body || "") + "</textarea></label>";

    html += '<div class="bank-edit-step-media">';
    html += '<p class="bank-edit-sublabel">' + ui("Images", "Ảnh") + "</p>";
    html += '<div data-step-images>';
    if (images.length) {
      images.forEach(function (img) { html += stepImageRowHtml(img); });
    } else {
      html += stepImageRowHtml({ src: "", alt: "" });
    }
    html += "</div>";
    html += '<button type="button" class="btn btn--small btn--ghost" data-add-step-image="1">' + ui("Add image", "Thêm ảnh") + "</button>";
    html += "</div>";

    html += '<div class="bank-edit-step-video">';
    html += '<p class="bank-edit-sublabel">' + ui("Video", "Video") + "</p>";
    html += '<label>' + ui("Video URL", "Đường dẫn video") + ' <input name="step_video" type="url" value="' + esc(step.video || "") + '" data-step-video-url></label>';
    if (step.video && /youtube|youtu\.be|vimeo|nocookie/i.test(step.video)) {
      html += '<div class="bank-edit-video-preview"><iframe src="' + esc(step.video) + '" title="' + esc(uiText("Step video", "Video bước")) + '" loading="lazy" allowfullscreen></iframe></div>';
    } else if (step.video && /\.(mp4|webm|ogg)(\?|$)/i.test(step.video)) {
      html += '<div class="bank-edit-video-preview"><video src="' + esc(step.video) + '" controls preload="metadata"></video></div>';
    } else {
      html += '<div class="bank-edit-video-preview" hidden></div>';
    }
    html += '<div class="bank-edit-media-actions">';
    html += '<label class="btn btn--small btn--ghost bank-edit-file-btn">' + ui("Upload video", "Tải video") + '<input type="file" accept="video/*" data-step-video-file hidden></label>';
    html += '<button type="button" class="btn btn--small btn--ghost" data-clear-step-video="1">' + ui("Clear video", "Xóa video") + "</button>";
    html += "</div>";
    if (!cloudinaryConfig() || !cloudinaryConfig().uploadPreset) {
      html += '<p class="guide-mock-note">' + ui("Upload uses local preview until Cloudinary uploadPreset is set.", "Tải lên chỉ xem trước trên máy cho đến khi đặt uploadPreset của Cloudinary.") + "</p>";
    }
    html += "</div>";

    html += '<div class="bank-edit-step-tools">';
    html += '<button type="button" class="btn btn--small btn--ghost" data-delete-step="1">' + ui("Delete", "Xóa") + "</button>";
    html += "</div>";

    html += "</fieldset>";
    return html;
  }

  function collectStepsFromForm(form) {
    var steps = [];
    form.querySelectorAll("[data-step-row]").forEach(function (row) {
      var summaryEl = row.querySelector('[name="step_summary"]');
      var bodyEl = row.querySelector('[name="step_body"]');
      var videoEl = row.querySelector('[name="step_video"]');
      var summary = summaryEl ? String(summaryEl.value || "").trim() : "";
      var body = bodyEl ? String(bodyEl.value || "").trim() : "";
      var video = videoEl ? String(videoEl.value || "").trim() : "";
      var images = [];
      row.querySelectorAll("[data-step-image-row]").forEach(function (imgRow) {
        var srcEl = imgRow.querySelector("[data-step-image-src]");
        var altEl = imgRow.querySelector("[data-step-image-alt]");
        var src = srcEl ? String(srcEl.value || "").trim() : "";
        if (!src) return;
        images.push({
          src: src,
          alt: altEl ? String(altEl.value || "").trim() : ""
        });
      });
      if (!summary && !body && !video && !images.length) return;
      steps.push({
        summary: summary || ("Step " + (steps.length + 1)),
        body: body,
        images: images,
        video: video
      });
    });
    return steps;
  }

  function applyBankEdit(lessonId, fields) {
    var id = String(lessonId);
    var lesson = catalog[id];
    if (!lesson || !fields) return false;
    lesson.name = String(fields.name || "").trim() || "Untitled";
    lesson.nameVi = String(fields.nameVi || "").trim();
    lesson.goal = String(fields.goal || "").trim();
    lesson.done = String(fields.done || "").trim();
    lesson.course = normalizeCourse(fields.course, id);
    var guide = getGuide(lesson);
    guide.title = lesson.name;
    guide.goal = lesson.goal;
    guide.done = lesson.done;
    guide.unfinished = String(fields.unfinished || "").trim();
    guide.prepare = String(fields.prepare || "").split("\n").map(function (line) {
      return line.trim();
    }).filter(Boolean);

    var examples = [];
    var exSrc = fields.exampleSrc || [];
    var exAlt = fields.exampleAlt || [];
    for (var e = 0; e < exSrc.length; e++) {
      var src = String(exSrc[e] || "").trim();
      if (!src) continue;
      examples.push({ src: src, alt: String(exAlt[e] || "").trim() });
    }
    guide.examples = examples;
    lesson.examples = examples.slice();

    var steps = Array.isArray(fields.steps) ? fields.steps : [];
    if (!steps.length) steps = defaultGuideFor(lesson).steps;
    guide.steps = steps.map(function (step, i) {
      return {
        summary: String((step && step.summary) || ("Step " + (i + 1))),
        body: String((step && step.body) || ""),
        images: Array.isArray(step && step.images) ? step.images.filter(function (img) { return img && img.src; }) : [],
        video: String((step && step.video) || "")
      };
    });

    defaultGuides[id] = guide;
    saveBank();
    saveGuides();
    return true;
  }

  function guideBodyHtml(lesson) {
    var guide = getGuide(lesson) || {};
    var html = "";
    if (guide.goal) html += '<p class="lesson-goal"><strong>' + ui("Goal.", "Mục tiêu.") + "</strong> " + esc(guide.goal) + "</p>";
    if (guide.done) html += '<p class="done-cue"><strong>' + ui("Done when:", "Hoàn thành khi:") + "</strong> " + esc(guide.done) + "</p>";
    if (guide.unfinished) html += "<p><strong>" + ui("If it is not finished.", "Nếu chưa xong.") + "</strong> " + esc(guide.unfinished) + "</p>";

    var pics = (guide.examples && guide.examples.length) ? guide.examples : ((lesson && lesson.examples) || []);
    if ((guide.prepare && guide.prepare.length) || pics.length) {
      html += '<section class="guide-section"><p class="section-label">' + ui("Prepare", "Chuẩn bị") + "</p>";
      if (guide.prepare && guide.prepare.length) {
        html += '<ul class="plain-list">';
        guide.prepare.forEach(function (item) {
          html += "<li>" + esc(item) + "</li>";
        });
        html += "</ul>";
      }
      if (pics.length) {
        html += '<figure class="session-examples">';
        pics.forEach(function (img) {
          html += '<img src="' + esc(img.src) + '" alt="' + esc(img.alt || "") + '" width="500" height="375" loading="lazy">';
        });
        html += "<figcaption>" + ui("Prepare pictures", "Ảnh chuẩn bị") + "</figcaption></figure>";
      }
      html += "</section>";
    }

    if (guide.steps && guide.steps.length) {
      html += '<section class="guide-section"><p class="section-label">' + ui("In class", "Trong lớp") + '</p><div class="inclass-text">';
      guide.steps.forEach(function (step) {
        var summary = String(step.summary || "").trim();
        var body = String(step.body || "").trim();
        html += '<div class="inclass-step">';
        if (summary) html += "<p><strong>" + esc(summary) + "</strong></p>";
        if (body && body !== summary) html += "<p>" + esc(body) + "</p>";
        if (step.video) {
          html += '<div class="explain__video"><iframe src="' + esc(step.video) + '" title="' + esc(summary || uiText("Step video", "Video bước")) + '" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>';
        }
        if (step.images && step.images.length) {
          html += '<figure class="explain__figs">';
          step.images.forEach(function (img) {
            html += '<img src="' + esc(img.src) + '" alt="' + esc(img.alt || "") + '" width="800" height="500" loading="lazy">';
          });
          html += "</figure>";
        }
        html += "</div>";
      });
      html += "</div></section>";
    }
    return html;
  }

  function sessionGuideHtml(s, role, today) {
    var guide = getGuide(s);
    var word = statusWord(s, today);
    var idx = Number(s.n) - 1;
    var meta = continueMeta(idx);
    var isAdmin = role === "admin";
    var cls = word === "Done" ? "is-done" : (word === "Today" ? "is-now" : "");
    var html = '<article class="roadmap__item lesson guide-view ' + cls + '" id="session-detail">';
    html += '<div class="roadmap__head"><span class="roadmap__num">' + s.n + '</span></div>';
    html += '<p class="section-label">' + ui("Teacher guide", "Giáo án") + "</p>";
    html += "<h2>" + nameHtml({ name: guide.title || s.name, nameVi: s.nameVi }) + "</h2>";
    if (isAdmin) {
      html += '<div class="guide-mock-tools"><button type="button" class="btn btn--small" data-edit-bank="' + esc(s.lessonId || s.id) + '">' + ui("Edit session", "Sửa buổi") + "</button>";
      html += '<span class="guide-mock-note">' + ui("Edits the shared session card (every student)", "Sửa thẻ buổi dùng chung cho mọi học viên") + "</span></div>";
    }
    html += guideBodyHtml(s);

    if (isAdmin) {
      html += '<div class="admin-session-tools">';
      if (word !== "Today") {
        html += '<button type="button" class="btn btn--small" data-mark-today="' + s.n + '">' + ui("Mark as Today", "Đặt Hôm nay") + "</button>";
      } else {
        html += '<p class="admin-session-tools__now">' + ui("This is Today", "Đây là Hôm nay") + "</p>";
      }
      if (meta.laterOfPair) {
        html += '<button type="button" class="btn btn--small btn--ghost" data-split-sid="' + esc(s.sid) + '">' + ui("Split", "Tách") + "</button>";
      }
      html += "</div>";
    }
    if (role === "teacher") html += afterClassFormHtml(s);
    html += "</article>";
    return html;
  }

  function adminGuideHtml(s, role, today) {
    return sessionGuideHtml(s, role || "admin", today);
  }

  function templateGuideHtml(lesson) {
    if (!lesson) return "";
    var html = '<article class="roadmap__item lesson guide-view bank-view" id="session-detail">';
    html += '<p class="section-label">' + ui("Teacher guide", "Giáo án") + "</p>";
    html += "<h2>" + nameHtml(lesson) + "</h2>";
    html += '<p class="guide-course">' + ui("Course:", "Khóa:") + " " + esc(courseName(lesson.course)) + "</p>";
    html += '<div class="guide-mock-tools"><button type="button" class="btn btn--small" data-edit-bank="' + esc(lesson.id) + '">' + ui("Edit session", "Sửa buổi") + "</button>";
    html += '<span class="guide-mock-note">' + ui("Viewing Sessions bank template", "Đang xem mẫu trong ngân hàng buổi") + "</span></div>";
    html += guideBodyHtml(lesson);
    html += "</article>";
    return html;
  }

  function bankEditHtml(lesson) {
    if (!lesson) return "";
    var guide = getGuide(lesson);
    var prepareText = (guide.prepare || []).join("\n");
    var examples = (guide.examples && guide.examples.length) ? guide.examples : (lesson.examples || []);
    var steps = (guide.steps && guide.steps.length) ? guide.steps : defaultGuideFor(lesson).steps;
    var html = '<article class="roadmap__item lesson guide-view bank-edit" id="session-detail">';
    html += '<p class="section-label">' + ui("Edit session template", "Sửa mẫu buổi") + "</p>";
    html += "<h2>" + nameHtml(lesson) + "</h2>";
    html += '<form class="bank-edit-form" data-bank-edit="' + esc(lesson.id) + '">';

    html += '<section class="bank-edit-section">';
    html += '<h3 class="bank-edit-section__title">' + ui("Title and goal", "Tên và mục tiêu") + "</h3>";
    html += '<div class="bank-edit-section__body">';
    html += '<label>' + ui("Course", "Khóa") + '<select name="course">' + courseOptionsHtml(normalizeCourse(lesson.course, lesson.id)) + "</select></label>";
    html += '<label>' + ui("Title (EN)", "Tên tiếng Anh") + '<input name="name" type="text" value="' + esc(lesson.name || "") + '" required></label>';
    html += '<label>' + ui("Title (VI)", "Tên tiếng Việt") + '<input name="nameVi" type="text" value="' + esc(lesson.nameVi || "") + '"></label>';
    html += '<label>' + ui("Goal", "Mục tiêu") + '<textarea name="goal" rows="3">' + esc(guide.goal || "") + "</textarea></label>";
    html += '<label>' + ui("Done when", "Hoàn thành khi") + '<textarea name="done" rows="2">' + esc(guide.done || "") + "</textarea></label>";
    html += '<label>' + ui("If unfinished", "Nếu chưa xong") + '<textarea name="unfinished" rows="2">' + esc(guide.unfinished || "") + "</textarea></label>";
    html += "</div></section>";

    html += '<section class="bank-edit-section">';
    html += '<h3 class="bank-edit-section__title">' + ui("Prepare", "Chuẩn bị") + "</h3>";
    html += '<div class="bank-edit-section__body">';
    html += '<label class="bank-edit-block">' + ui("Prepare text", "Chữ chuẩn bị") + ' <span class="bank-edit-hint">' + ui("(one item per line)", "(mỗi dòng một ý)") + "</span>";
    html += '<textarea name="prepare" rows="4">' + esc(prepareText) + "</textarea></label>";
    html += '<p class="bank-edit-sublabel">' + ui("Prepare pictures", "Ảnh chuẩn bị") + "</p>";
    html += '<div class="bank-edit-prepare-images" data-prepare-images>';
    if (examples.length) {
      examples.forEach(function (img) { html += prepareImageRowHtml(img); });
    } else {
      html += prepareImageRowHtml({ src: "", alt: "" });
    }
    html += "</div>";
    html += '<button type="button" class="btn btn--small btn--ghost" data-add-prepare-image="1">' + ui("Add image", "Thêm ảnh") + "</button>";
    html += "</div></section>";

    html += '<section class="bank-edit-section">';
    html += '<h3 class="bank-edit-section__title">' + ui("In class", "Trong lớp") + "</h3>";
    html += '<div class="bank-edit-section__body">';
    html += '<div class="bank-edit-steps" data-bank-steps>';
    steps.forEach(function (step, i) {
      html += stepEditorHtml(step, i);
    });
    html += "</div>";
    html += '<button type="button" class="btn btn--small btn--ghost" data-add-step="1">' + ui("Add step", "Thêm bước") + "</button>";
    html += "</div></section>";

    html += '<div class="admin-session-tools bank-edit-actions">';
    html += '<button type="submit" class="btn btn--small">' + ui("Save", "Lưu") + "</button>";
    html += '<button type="button" class="btn btn--small btn--ghost" data-bank-cancel="1">' + ui("Cancel", "Hủy") + "</button>";
    if (!bankInUse(lesson.id) && templates.length > 1) {
      html += '<button type="button" class="btn btn--small btn--ghost" data-delete-bank="' + esc(lesson.id) + '">' + ui("Delete template", "Xóa mẫu") + "</button>";
    } else if (bankInUse(lesson.id)) {
      html += '<span class="guide-mock-note">' + ui("In Active — remove from Active before deleting", "Đang dùng — bỏ khỏi danh sách đang dùng trước khi xóa") + "</span>";
    }
    html += '<span class="guide-mock-note">' + ui("Saved for every student", "Lưu cho mọi học viên") + "</span>";
    html += "</div></form></article>";
    return html;
  }

  function detailHtml(s, role, today, here) {
    if (!s || !s.n) return "";
    if (role === "admin" || role === "teacher") {
      return sessionGuideHtml(s, role, today);
    }
    var word = statusWord(s, today);
    var cls = word === "Done" ? "is-done" : (word === "Today" ? "is-now" : "");
    var idx = Number(s.n) - 1;
    var meta = continueMeta(idx);
    var html = '<article class="roadmap__item ' + cls + '" id="session-detail"><div class="roadmap__head"><span class="roadmap__num">' + s.n + '</span></div><h2>' + nameHtml(s) + "</h2>";
    if (meta.continuing) {
      html += meta.laterOfPair
        ? '<p class="continue-note">' + ui("Continue — same artwork as session " + idx + ".", "Làm nốt — cùng bài với buổi " + idx + ".") + "</p>"
        : '<p class="continue-note">' + ui("Continue — continues into the next session.", "Làm nốt — tiếp sang buổi sau.") + "</p>";
    } else if (idx > 0 && sessions[idx - 1] && sessions[idx - 1].lessonId === s.lessonId && sessions[idx - 1].artworkId !== s.artworkId) {
      html += '<p class="continue-note continue-note--split">' + ui("New artwork, same skill", "Tác phẩm mới, cùng kỹ năng") + "</p>";
    }
    html += guideBodyHtml(s);
    if (role === "parent" && word === "Done") html += artworkHtml(s);
    if (role === "parent") html += afterClassReadHtml(s);
    html += "</article>";
    return html;
  }

  function clearDropMarks(root) {
    root.querySelectorAll(".track__item").forEach(function (item) {
      item.classList.remove("is-drop-before", "is-drop-after", "is-drop-swap", "is-dragging", "is-drag-armed", "is-drop-replace");
    });
  }

  // On a card face: left/right bands = insert; the rest (incl. full height) = swap.
  // Top/bottom of the face are NOT insert zones — that would break vertical-neighbor swaps
  // in the 6-column Active grid. Row gaps use insertFromSeam instead.
  function dropModeFromPoint(item, clientX, clientY) {
    var rect = item.getBoundingClientRect();
    var size = Math.max(rect.width, 1);
    var pos = clientX - rect.left;
    var minSwap = Math.max(size * 0.16, 24);
    var edgePx = Math.max(size * 0.42, 48);
    if (edgePx * 2 + minSwap > size) edgePx = Math.max(0, (size - minSwap) / 2);
    if (pos < edgePx) return "before";
    if (pos > size - edgePx) return "after";
    return "swap";
  }

  function activeTrackItems(track, excludeItem) {
    return Array.prototype.filter.call(track.children, function (el) {
      return el.classList && el.classList.contains("track__item") && el.getAttribute("data-pool") === "active" && el !== excludeItem;
    });
  }

  function gridColumnCount(track) {
    var cols = window.getComputedStyle(track).gridTemplateColumns;
    if (!cols || cols === "none") return 0;
    return cols.split(" ").filter(Boolean).length;
  }

  // Skip the dragged source / ghost: straight-up drops otherwise keep hitting the cell below.
  function hitActiveCard(root, clientX, clientY, excludeItem) {
    var stack = document.elementsFromPoint ? document.elementsFromPoint(clientX, clientY) : [];
    for (var s = 0; s < stack.length; s++) {
      var node = stack[s];
      if (!node || !node.closest) continue;
      var el = node.closest(".track__item");
      if (el && el.getAttribute("data-pool") === "active" && root.contains(el) && el !== excludeItem) return el;
    }
    var track = root.querySelector('ol.track[data-pool="active"]');
    if (!track) return null;
    var items = activeTrackItems(track, excludeItem);
    for (var i = 0; i < items.length; i++) {
      var r = items[i].getBoundingClientRect();
      if (clientX >= r.left && clientX <= r.right && clientY >= r.top && clientY <= r.bottom) return items[i];
    }
    return null;
  }

  function seamHit(a, b, clientX, clientY, vertical) {
    var pad = 24;
    var crossPad = 8;
    if (vertical) {
      // Same column, gap between rows
      if (Math.abs(a.left - b.left) > 12 && Math.abs(a.right - b.right) > 12) return false;
      var seamStart = a.bottom - pad;
      var seamEnd = b.top + pad;
      if (seamStart > seamEnd) return false;
      if (clientY < seamStart || clientY > seamEnd) return false;
      var left = Math.min(a.left, b.left) - crossPad;
      var right = Math.max(a.right, b.right) + crossPad;
      return clientX >= left && clientX <= right;
    }
    // Same row, gap between columns
    if (Math.abs(a.top - b.top) > 12 && Math.abs(a.bottom - b.bottom) > 12) return false;
    var hStart = a.right - pad;
    var hEnd = b.left + pad;
    if (hStart > hEnd) return false;
    if (clientX < hStart || clientX > hEnd) return false;
    var top = Math.min(a.top, b.top) - crossPad;
    var bottom = Math.max(a.bottom, b.bottom) + crossPad;
    return clientY >= top && clientY <= bottom;
  }

  // Gaps only (horizontal neighbors + vertical grid neighbors). Requires both-axis alignment.
  // Use full DOM order (do not drop the dragged card) so i+cols stays column-aligned.
  function insertFromSeam(track, excludeItem, clientX, clientY) {
    var items = Array.prototype.filter.call(track.children, function (el) {
      return el.classList && el.classList.contains("track__item") && el.getAttribute("data-pool") === "active";
    });
    if (!items.length) return null;
    var padPairs = [];
    var i;
    for (i = 0; i < items.length - 1; i++) {
      padPairs.push([items[i], items[i + 1], false]);
    }
    var cols = gridColumnCount(track);
    if (cols > 0) {
      for (i = 0; i + cols < items.length; i++) {
        padPairs.push([items[i], items[i + cols], true]);
      }
    }
    for (i = 0; i < padPairs.length; i++) {
      var aEl = padPairs[i][0];
      var bEl = padPairs[i][1];
      if (aEl === excludeItem || bEl === excludeItem) continue;
      var vertical = padPairs[i][2];
      var a = aEl.getBoundingClientRect();
      var b = bEl.getBoundingClientRect();
      if (!seamHit(a, b, clientX, clientY, vertical)) continue;
      return {
        el: aEl,
        toSid: aEl.getAttribute("data-slot-id"),
        mode: "after"
      };
    }
    return null;
  }

  // How far outside the Active strip still counts as a drop target (not a delete).
  var ACTIVE_DROP_NEAR_PX = 72;
  // Must be this far outside Active before a drop can remove the slot.
  var ACTIVE_DELETE_OUT_PX = 120;
  // Ignore short mid-drags: require this much travel before delete is allowed.
  var ACTIVE_DELETE_MIN_DRAG_PX = 72;

  function activeTrackRect(root) {
    var track = root.querySelector('ol.track[data-pool="active"]');
    return track ? track.getBoundingClientRect() : null;
  }

  function isNearActiveTrack(root, clientX, clientY, pad) {
    var trackRect = activeTrackRect(root);
    if (!trackRect) return false;
    return clientX >= trackRect.left - pad && clientX <= trackRect.right + pad &&
      clientY >= trackRect.top - pad && clientY <= trackRect.bottom + pad;
  }

  function isClearlyOutsideActive(root, clientX, clientY) {
    return !isNearActiveTrack(root, clientX, clientY, ACTIVE_DELETE_OUT_PX);
  }

  function resolveActiveDrop(root, clientX, clientY, excludeItem) {
    var track = root.querySelector('ol.track[data-pool="active"]');
    if (!track) return null;
    var trackRect = track.getBoundingClientRect();
    var nearTrack = clientX >= trackRect.left - ACTIVE_DROP_NEAR_PX && clientX <= trackRect.right + ACTIVE_DROP_NEAR_PX &&
      clientY >= trackRect.top - ACTIVE_DROP_NEAR_PX && clientY <= trackRect.bottom + ACTIVE_DROP_NEAR_PX;
    if (!nearTrack) return null;
    var items = activeTrackItems(track, excludeItem);
    if (!items.length) return null;

    // On a card first (fixes straight-up onto the cell above → swap).
    var over = hitActiveCard(root, clientX, clientY, excludeItem);
    if (over) {
      return {
        el: over,
        toSid: over.getAttribute("data-slot-id"),
        mode: dropModeFromPoint(over, clientX, clientY)
      };
    }

    var seam = insertFromSeam(track, excludeItem, clientX, clientY);
    if (seam) return seam;

    // Gap / miss: nearest card edge in 2D → insert only.
    var best = null;
    for (var i = 0; i < items.length; i++) {
      var rect = items[i].getBoundingClientRect();
      var edges = [
        { mode: "before", dist: Math.hypot(clientX - rect.left, clientY - (rect.top + rect.bottom) / 2) },
        { mode: "after", dist: Math.hypot(clientX - rect.right, clientY - (rect.top + rect.bottom) / 2) },
        { mode: "before", dist: Math.hypot(clientX - (rect.left + rect.right) / 2, clientY - rect.top) },
        { mode: "after", dist: Math.hypot(clientX - (rect.left + rect.right) / 2, clientY - rect.bottom) }
      ];
      for (var e = 0; e < edges.length; e++) {
        if (!best || edges[e].dist < best.dist) best = { el: items[i], mode: edges[e].mode, dist: edges[e].dist };
      }
    }
    if (!best) return null;
    return {
      el: best.el,
      toSid: best.el.getAttribute("data-slot-id"),
      mode: best.mode
    };
  }

  function cardInner(s, role, state, openN, bank) {
    var title = nameHtml(s);
    if (bank) {
      var chip = bankSort === "abc"
        ? '<span class="track__course">' + esc(courseName(normalizeCourse(s.course, s.id))) + "</span>"
        : "";
      return chip + '<span class="track__name">' + title + "</span>";
    }
    // Active strip: always show fixed slot number (position index). Lesson swap/replace keeps the number.
    return '<span class="track__num">' + s.n + '</span><span class="track__name">' + title + "</span>";
  }

  function cardHtml(s, role, state, openN, bank, index) {
    if (!s) return "";
    if (bank) {
      var tools = '<div class="track__bank-tools">' +
        '<button type="button" class="track__bank-dup" data-duplicate-bank="' + esc(s.id) + '" title="' + esc(uiText("Duplicate template", "Nhân bản mẫu")) + '" aria-label="' + esc(uiText("Duplicate", "Nhân bản") + " " + displayName(s)) + '">⧉</button>' +
        '<button type="button" class="track__bank-x" data-delete-bank="' + esc(s.id) + '" title="' + esc(uiText("Delete template", "Xóa mẫu")) + '" aria-label="' + esc(uiText("Delete", "Xóa") + " " + displayName(s)) + '">×</button>' +
        "</div>";
      var selected = viewingBankId === s.id || editingBankId === s.id;
      var openCls = selected ? " is-open" : "";
      return '<li class="track__item is-bank' + openCls + '" data-lesson-id="' + s.id + '" data-pool="bank">' +
        '<button type="button" data-view-bank="' + esc(s.id) + '" aria-pressed="' + (selected ? "true" : "false") + '" aria-controls="session-detail" aria-label="' + esc(displayName(s) + " " + uiText("(bank)", "(ngân hàng)")) + '">' +
        cardInner(s, role, state, openN, true) + "</button>" + tools + "</li>";
    }
    var word = statusWord(s, state.session);
    var cls = word === "Done" ? "is-done" : (word === "Today" ? "is-now" : "is-upcoming");
    if (s.n === openN) cls += " is-open";
    var meta = continueMeta(index);
    if (meta.continuing) {
      cls += " is-continue";
      if (meta.start) cls += " is-continue-start";
      if (meta.mid) cls += " is-continue-mid";
      if (meta.end) cls += " is-continue-end";
    } else if (index > 0 && sessions[index - 1].lessonId === s.lessonId && sessions[index - 1].artworkId !== s.artworkId) {
      cls += " is-split-peer";
    }
    var label = word === "Coming up" ? ' aria-label="' + esc(uiText("Session", "Buổi") + " " + s.n + " — " + displayName(s)) + '"' : "";
    var splitBtn = "";
    if (role === "admin" && meta.laterOfPair) {
      splitBtn = '<button type="button" class="track__split" data-split-sid="' + esc(s.sid) + '" title="' + esc(uiText("Split", "Tách")) + '">' + ui("Split", "Tách") + "</button>";
    }
    return '<li class="track__item ' + cls + '" data-slot-id="' + esc(s.sid) + '" data-lesson-id="' + esc(s.lessonId) + '" data-pool="active">' +
      '<button type="button" data-open-session="' + s.n + '" aria-pressed="' + (s.n === openN ? "true" : "false") + '" aria-controls="session-detail"' + label + ">" +
      cardInner(s, role, state, openN, false) +
      "</button>" + splitBtn + "</li>";
  }

  function openSessionDetail(root, role, state, here, button, openRef) {
    var n = button.getAttribute("data-open-session");
    if (!n) return;
    editingBankId = null;
    viewingBankId = null;
    var openLesson = find(n);
    if (openLesson) openRef.sid = openLesson.sid;
    root.querySelectorAll("[data-open-session]").forEach(function (other) {
      var on = other === button;
      other.setAttribute("aria-pressed", on ? "true" : "false");
      other.parentNode.classList.toggle("is-open", on);
    });
    root.querySelector("[data-session-detail]").innerHTML = detailHtml(find(n), role, state.session, here);
    bindAdminTools(root);
  }

  function bindAdminTools(root) {
    root.querySelectorAll("[data-mark-today]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        if (setToday(btn.getAttribute("data-mark-today"))) {
          editingBankId = null;
          viewingBankId = null;
          render(null);
          if (typeof window.ATH_onRoadmapReorder === "function") window.ATH_onRoadmapReorder();
        }
      });
    });
    root.querySelectorAll("[data-split-sid]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        var sid = btn.getAttribute("data-split-sid");
        if (splitContinue(sid)) {
          editingBankId = null;
          viewingBankId = null;
          render(sid);
          if (typeof window.ATH_onRoadmapReorder === "function") window.ATH_onRoadmapReorder();
        }
      });
    });
    root.querySelectorAll("[data-bank-course-filter]").forEach(function (sel) {
      sel.addEventListener("change", function (event) {
        event.stopPropagation();
        saveBankCourseFilter(sel.value);
        render(null);
      });
    });
    root.querySelectorAll("[data-bank-sort]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        saveBankSort(btn.getAttribute("data-bank-sort"));
        render(null);
      });
    });
    root.querySelectorAll("[data-add-bank]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        if (suppressUiClick) return;
        if (addBankTemplate(btn.getAttribute("data-add-bank"))) {
          render(null);
          if (typeof window.ATH_onRoadmapReorder === "function") window.ATH_onRoadmapReorder();
        }
      });
    });
    root.querySelectorAll("[data-duplicate-bank]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        if (suppressUiClick) return;
        var id = btn.getAttribute("data-duplicate-bank");
        if (!confirmBankDuplicate()) return;
        if (duplicateBankTemplate(id)) {
          render(null);
          if (typeof window.ATH_onRoadmapReorder === "function") window.ATH_onRoadmapReorder();
        }
      });
    });
    root.querySelectorAll("[data-delete-bank]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        if (suppressUiClick) return;
        var id = btn.getAttribute("data-delete-bank");
        if (deleteBankTemplate(id)) {
          render(null);
          if (typeof window.ATH_onRoadmapReorder === "function") window.ATH_onRoadmapReorder();
        }
      });
    });
    root.querySelectorAll("[data-view-bank]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        if (suppressUiClick) return;
        editingBankId = null;
        viewingBankId = btn.getAttribute("data-view-bank");
        render(null);
      });
    });
    root.querySelectorAll("[data-edit-bank]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        if (suppressUiClick) return;
        var id = btn.getAttribute("data-edit-bank");
        viewingBankId = id;
        editingBankId = id;
        render(null);
      });
    });
    root.querySelectorAll("[data-bank-cancel]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        editingBankId = null;
        // Stay on the viewed template (content), do not keep the edit form open.
        render(null);
      });
    });
    function allValues(form, name) {
      return Array.prototype.map.call(form.querySelectorAll('[name="' + name + '"]'), function (el) {
        return el.value;
      });
    }

    function renumberStepLegends(wrap) {
      wrap.querySelectorAll("[data-step-row]").forEach(function (row, i) {
        var legend = row.querySelector("legend");
        if (legend) legend.innerHTML = ui("Step " + (i + 1), "Bước " + (i + 1));
      });
    }

    function bindStepMedia(scope) {
      scope.querySelectorAll("[data-add-step-image]").forEach(function (btn) {
        if (btn.getAttribute("data-bound") === "1") return;
        btn.setAttribute("data-bound", "1");
        btn.addEventListener("click", function (event) {
          event.preventDefault();
          event.stopPropagation();
          var box = btn.parentNode && btn.parentNode.querySelector("[data-step-images]");
          if (!box) return;
          box.insertAdjacentHTML("beforeend", stepImageRowHtml({ src: "", alt: "" }));
          bindStepMedia(box.lastElementChild || box);
        });
      });

      scope.querySelectorAll("[data-remove-step-image]").forEach(function (btn) {
        if (btn.getAttribute("data-bound") === "1") return;
        btn.setAttribute("data-bound", "1");
        btn.addEventListener("click", function (event) {
          event.preventDefault();
          event.stopPropagation();
          var row = btn.closest("[data-step-image-row]");
          var box = btn.closest("[data-step-images], [data-prepare-images]");
          if (!row || !box) return;
          var isPrepare = box.hasAttribute("data-prepare-images");
          row.parentNode.removeChild(row);
          if (!box.querySelector("[data-step-image-row]")) {
            box.insertAdjacentHTML("beforeend", isPrepare ? prepareImageRowHtml({ src: "", alt: "" }) : stepImageRowHtml({ src: "", alt: "" }));
            bindStepMedia(box);
          }
        });
      });

      scope.querySelectorAll("[data-step-image-file]").forEach(function (input) {
        if (input.getAttribute("data-bound") === "1") return;
        input.setAttribute("data-bound", "1");
        input.addEventListener("change", function () {
          var file = input.files && input.files[0];
          if (!file) return;
          var row = input.closest("[data-step-image-row]");
          if (!row) return;
          var srcInput = row.querySelector("[data-step-image-src]");
          var preview = row.querySelector("[data-step-image-preview]");
          var status = row.querySelector("[data-upload-status]");
          if (!status) {
            status = document.createElement("p");
            status.className = "guide-mock-note";
            status.setAttribute("data-upload-status", "");
            row.appendChild(status);
          }
          status.textContent = uiText("Uploading…", "Đang tải…");
          uploadMediaFile(file, "image").then(function (url) {
            if (!url) throw new Error("empty-url");
            if (srcInput) {
              srcInput.value = url;
              srcInput.dispatchEvent(new Event("input", { bubbles: true }));
            }
            if (preview) {
              preview.src = url;
              preview.hidden = false;
            }
            status.textContent = cloudinaryConfig() && cloudinaryConfig().uploadPreset ? uiText("Uploaded to Cloudinary (“" + currentSessionCardMeta().folderSlug + "”).", "Đã tải lên Cloudinary (“" + currentSessionCardMeta().folderSlug + "”).") : uiText("Local preview (paste a Cloudinary URL when ready).", "Xem trước trên máy (dán đường dẫn Cloudinary khi sẵn sàng).");
          }).catch(function () {
            status.textContent = uiText("Upload failed. Try again.", "Tải lên không được. Thử lại.");
          }).then(function () {
            input.value = "";
          });
        });
      });

      scope.querySelectorAll("[data-step-image-src]").forEach(function (input) {
        if (input.getAttribute("data-bound") === "1") return;
        input.setAttribute("data-bound", "1");
        input.addEventListener("input", function () {
          var row = input.closest("[data-step-image-row]");
          var preview = row && row.querySelector("[data-step-image-preview]");
          if (!preview) return;
          if (input.value.trim()) {
            preview.src = input.value.trim();
            preview.hidden = false;
          } else {
            preview.removeAttribute("src");
            preview.hidden = true;
          }
        });
      });

      scope.querySelectorAll("[data-step-video-file]").forEach(function (input) {
        if (input.getAttribute("data-bound") === "1") return;
        input.setAttribute("data-bound", "1");
        input.addEventListener("change", function () {
          var file = input.files && input.files[0];
          if (!file) return;
          var block = input.closest(".bank-edit-step-video");
          var urlInput = block && block.querySelector("[data-step-video-url]");
          var preview = block && block.querySelector(".bank-edit-video-preview");
          var note = block && block.querySelector("[data-video-upload-status]");
          if (!note && block) {
            note = document.createElement("p");
            note.className = "guide-mock-note";
            note.setAttribute("data-video-upload-status", "");
            block.appendChild(note);
          }
          if (note) note.textContent = uiText("Uploading…", "Đang tải…");
          uploadMediaFile(file, "video").then(function (url) {
            if (!url) throw new Error("empty-url");
            if (urlInput) urlInput.value = url;
            if (preview) {
              preview.hidden = false;
              if (/^data:video\//i.test(url) || /\.(mp4|webm|ogg)(\?|$)/i.test(url)) {
                preview.innerHTML = '<video src="' + esc(url) + '" controls preload="metadata"></video>';
              } else {
                preview.innerHTML = '<p class="guide-mock-note">' + ui("Video URL set.", "Đã đặt đường dẫn video.") + "</p>";
              }
            }
            if (note) note.textContent = cloudinaryConfig() && cloudinaryConfig().uploadPreset ? uiText("Uploaded to Cloudinary (“" + currentSessionCardMeta().folderSlug + "”).", "Đã tải lên Cloudinary (“" + currentSessionCardMeta().folderSlug + "”).") : uiText("Local preview URL set.", "Đã đặt đường dẫn xem trước trên máy.");
          }).catch(function () {
            if (note) note.textContent = uiText("Upload failed. Paste a Video URL instead.", "Tải lên không được. Dán đường dẫn video thay thế.");
          }).then(function () {
            input.value = "";
          });
        });
      });

      scope.querySelectorAll("[data-clear-step-video]").forEach(function (btn) {
        if (btn.getAttribute("data-bound") === "1") return;
        btn.setAttribute("data-bound", "1");
        btn.addEventListener("click", function (event) {
          event.preventDefault();
          event.stopPropagation();
          var block = btn.closest(".bank-edit-step-video");
          var urlInput = block && block.querySelector("[data-step-video-url]");
          var preview = block && block.querySelector(".bank-edit-video-preview");
          if (urlInput) urlInput.value = "";
          if (preview) {
            preview.innerHTML = "";
            preview.hidden = true;
          }
        });
      });
    }

    function syncStepDeleteButtons(wrap) {
      if (!wrap) return;
      var rows = wrap.querySelectorAll("[data-step-row]");
      var alone = rows.length <= 1;
      rows.forEach(function (row) {
        var btn = row.querySelector("[data-delete-step]");
        if (!btn) return;
        btn.disabled = alone;
        btn.hidden = alone;
      });
    }

    function bindDeleteStepButtons(scope) {
      if (!scope || !scope.querySelectorAll) return;
      scope.querySelectorAll("[data-delete-step]").forEach(function (btn) {
        if (btn.getAttribute("data-bound-delete-step") === "1") return;
        btn.setAttribute("data-bound-delete-step", "1");
        btn.addEventListener("click", function (event) {
          event.preventDefault();
          event.stopPropagation();
          var row = btn.closest("[data-step-row]");
          var wrap = root.querySelector("[data-bank-steps]");
          if (!row || !wrap) return;
          if (wrap.querySelectorAll("[data-step-row]").length <= 1) return;
          if (row.parentNode) row.parentNode.removeChild(row);
          renumberStepLegends(wrap);
          syncStepDeleteButtons(wrap);
        });
      });
    }

    root.querySelectorAll("[data-add-step]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        var wrap = root.querySelector("[data-bank-steps]");
        if (!wrap) return;
        var n = wrap.querySelectorAll("[data-step-row]").length;
        wrap.insertAdjacentHTML("beforeend", stepEditorHtml({ summary: "", body: "", images: [], video: "" }, n));
        renumberStepLegends(wrap);
        bindStepMedia(wrap.lastElementChild || wrap);
        bindDeleteStepButtons(wrap.lastElementChild || wrap);
        syncStepDeleteButtons(wrap);
      });
    });

    bindDeleteStepButtons(root);
    syncStepDeleteButtons(root.querySelector("[data-bank-steps]"));
    bindStepMedia(root);

    root.querySelectorAll("[data-add-prepare-image]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        var box = root.querySelector("[data-prepare-images]");
        if (!box) return;
        box.insertAdjacentHTML("beforeend", prepareImageRowHtml({ src: "", alt: "" }));
        bindStepMedia(box.lastElementChild || box);
      });
    });

    root.querySelectorAll("form[data-bank-edit]").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        event.stopPropagation();
        var id = form.getAttribute("data-bank-edit");
        var data = new FormData(form);
        if (applyBankEdit(id, {
          name: data.get("name"),
          nameVi: data.get("nameVi"),
          course: data.get("course"),
          goal: data.get("goal"),
          done: data.get("done"),
          unfinished: data.get("unfinished"),
          prepare: data.get("prepare"),
          exampleSrc: allValues(form, "example_src"),
          exampleAlt: allValues(form, "example_alt"),
          steps: collectStepsFromForm(form)
        })) {
          editingBankId = null;
          viewingBankId = id;
          render(null);
          if (typeof window.ATH_onRoadmapReorder === "function") window.ATH_onRoadmapReorder();
        }
      });
    });
  }

  function bindAdminSort(root, role, state, here, openSid) {
    var openRef = { sid: openSid };
    var drag = null;
    var suppressClick = false;
    var TOUCH_HOLD_MS = 220;
    var HOLD_CANCEL_PX2 = 100; // 10px — finger moved while waiting → treat as scroll
    var ACTIVE_DELETE_MIN_DRAG_PX2 = ACTIVE_DELETE_MIN_DRAG_PX * ACTIVE_DELETE_MIN_DRAG_PX;

    function clearHoldTimer() {
      if (!drag || !drag.holdTimer) return;
      clearTimeout(drag.holdTimer);
      drag.holdTimer = null;
    }

    function onTouchMoveBlock(event) {
      // Non-passive touchmove: once armed, block page scroll for this gesture.
      if (!drag || !drag.armed) return;
      if (event.cancelable) event.preventDefault();
    }

    function lockScrollForDrag() {
      if (!drag || drag.scrollLocked) return;
      drag.scrollLocked = true;
      drag.scrollY = window.scrollY || window.pageYOffset || 0;
      // Overflow-only lock — avoid body position:fixed (layout jump cancels iPad bank drags).
      document.documentElement.classList.add("is-drag-scroll-lock");
      document.body.classList.add("is-sorting-track", "is-drag-scroll-lock");
      document.documentElement.style.overflow = "hidden";
      document.body.style.overflow = "hidden";
      document.documentElement.style.touchAction = "none";
      document.body.style.touchAction = "none";
      window.addEventListener("touchmove", onTouchMoveBlock, { capture: true, passive: false });
    }

    function unlockScrollForDrag() {
      if (drag && drag.scrollLocked) {
        drag.scrollLocked = false;
      } else if (!document.body.classList.contains("is-drag-scroll-lock")) {
        return;
      }
      window.removeEventListener("touchmove", onTouchMoveBlock, { capture: true });
      document.documentElement.classList.remove("is-drag-scroll-lock");
      document.body.classList.remove("is-drag-scroll-lock");
      document.documentElement.style.overflow = "";
      document.body.style.overflow = "";
      document.documentElement.style.touchAction = "";
      document.body.style.touchAction = "";
    }

    function forceGhostStyles(ghost, widthPx) {
      ghost.style.setProperty("position", "fixed", "important");
      ghost.style.setProperty("left", "0px", "important");
      ghost.style.setProperty("top", "0px", "important");
      ghost.style.setProperty("right", "auto", "important");
      ghost.style.setProperty("bottom", "auto", "important");
      ghost.style.setProperty("margin", "0", "important");
      ghost.style.setProperty("transform", "none", "important");
      ghost.style.setProperty("z-index", "2147483000", "important");
      ghost.style.setProperty("pointer-events", "none", "important");
      ghost.style.setProperty("touch-action", "none", "important");
      ghost.style.setProperty("opacity", "0.92", "important");
      ghost.style.setProperty("list-style", "none", "important");
      if (widthPx) ghost.style.setProperty("width", widthPx + "px", "important");
    }

    function placeGhost(clientX, clientY) {
      if (!drag || !drag.ghost) return;
      forceGhostStyles(drag.ghost, drag.item ? drag.item.offsetWidth : null);
      drag.ghost.style.setProperty("left", (clientX - drag.offsetX) + "px", "important");
      drag.ghost.style.setProperty("top", (clientY - drag.offsetY) + "px", "important");
    }

    function createDragGhost(clientX, clientY) {
      if (!drag || drag.ghost) return;
      var rect = drag.item.getBoundingClientRect();
      var ghost = drag.item.cloneNode(true);
      // Keep track__item card chrome; drop bank/open/armed state that breaks fixed positioning.
      ghost.classList.add("track__ghost");
      ghost.classList.remove("is-bank", "is-bank-add", "is-open", "is-drag-armed", "is-dragging");
      ghost.removeAttribute("data-slot-id");
      ghost.removeAttribute("data-lesson-id");
      ghost.removeAttribute("data-pool");
      ghost.querySelectorAll("button").forEach(function (btn) {
        btn.setAttribute("tabindex", "-1");
        btn.setAttribute("disabled", "");
        btn.style.touchAction = "none";
      });
      var tools = ghost.querySelector(".track__bank-tools");
      if (tools && tools.parentNode) tools.parentNode.removeChild(tools);
      forceGhostStyles(ghost, rect.width);
      // Append outside page/theme wrappers so fixed coords are viewport-relative.
      document.documentElement.appendChild(ghost);
      drag.ghost = ghost;
      drag.offsetX = clientX - rect.left;
      drag.offsetY = clientY - rect.top;
      placeGhost(clientX, clientY);
    }

    function armDrag() {
      if (!drag || drag.armed) return;
      drag.armed = true;
      drag.item.classList.add("is-drag-armed");
      drag.item.style.touchAction = "none";
      drag.item.querySelectorAll("button").forEach(function (btn) {
        btn.style.touchAction = "none";
      });
      // Bank cards live in details.pool-bank — freeze that subtree too.
      drag.bankFold = drag.item.closest ? drag.item.closest("details.pool-bank") : null;
      if (drag.bankFold) {
        drag.bankFold.open = true;
        drag.bankFold.style.touchAction = "none";
        if (drag.bankFold.style) drag.bankFold.style.overflow = "visible";
      }
      lockScrollForDrag();
      try {
        var cap = drag.captureEl || drag.item;
        if (drag.pointerId != null && cap && cap.setPointerCapture) {
          cap.setPointerCapture(drag.pointerId);
        }
      } catch (err) {}
      // Pick up immediately on arm so Sessions bank matches Active (no 6px wait).
      createDragGhost(drag.lastX != null ? drag.lastX : drag.startX, drag.lastY != null ? drag.lastY : drag.startY);
      drag.item.classList.add("is-dragging");
    }

    function clearDragChrome(item) {
      if (item) {
        item.classList.remove("is-dragging", "is-drag-armed");
        item.style.touchAction = "";
        item.querySelectorAll("button").forEach(function (btn) {
          btn.style.touchAction = "";
        });
        try {
          var cap = (drag && drag.captureEl) || item;
          if (drag && drag.pointerId != null && cap && cap.releasePointerCapture) {
            cap.releasePointerCapture(drag.pointerId);
          }
        } catch (err) {}
      }
      if (drag && drag.bankFold) {
        drag.bankFold.style.touchAction = "";
        drag.bankFold.style.overflow = "";
      }
      unlockScrollForDrag();
      document.body.classList.remove("is-sorting-track", "is-drop-remove");
    }

    function looksLikeBogusPointer(clientX, clientY) {
      if (!isFinite(clientX) || !isFinite(clientY)) return true;
      // pointercancel / scroll handoff often reports 0,0 — never treat as a real drop point.
      if (clientX === 0 && clientY === 0 && (drag.startX > 8 || drag.startY > 8)) return true;
      return false;
    }

    function canDeleteActiveDrop(clientX, clientY) {
      if (!drag || drag.fromPool !== "active" || !drag.active) return false;
      if (looksLikeBogusPointer(clientX, clientY)) return false;
      var dx = clientX - drag.startX;
      var dy = clientY - drag.startY;
      var dist2 = dx * dx + dy * dy;
      if (dist2 < ACTIVE_DELETE_MIN_DRAG_PX2 && (!drag.maxDist2 || drag.maxDist2 < ACTIVE_DELETE_MIN_DRAG_PX2)) {
        return false;
      }
      return isClearlyOutsideActive(root, clientX, clientY);
    }

    function finishDrag(clientX, clientY) {
      if (!drag) return;
      if (looksLikeBogusPointer(clientX, clientY)) {
        if (drag.lastX != null && drag.lastY != null) {
          clientX = drag.lastX;
          clientY = drag.lastY;
        } else {
          if (drag.ghost && drag.ghost.parentNode) drag.ghost.parentNode.removeChild(drag.ghost);
          clearDropMarks(root);
          clearDragChrome(drag.item);
          drag = null;
          return;
        }
      }
      var ghost = drag.ghost;
      var item = drag.item;
      var target = document.elementFromPoint(clientX, clientY);
      var over = target && target.closest ? target.closest(".track__item") : null;
      var changed = false;
      if (drag.fromPool === "bank") {
        var bankDrop = resolveActiveDrop(root, clientX, clientY, item);
        if (bankDrop) {
          changed = bankDrop.mode === "swap"
            ? replaceFromBank(bankDrop.toSid, drag.lessonId)
            : insertFromBank(bankDrop.toSid, drag.lessonId, bankDrop.mode === "after");
        } else if (!(over && root.contains(over) && over.getAttribute("data-pool") === "bank")) {
          changed = deleteBankTemplate(drag.lessonId);
        }
      } else if (drag.fromPool === "active") {
        var drop = resolveActiveDrop(root, clientX, clientY, item);
        if (drop) {
          if (drop.mode === "swap") changed = swapActive(drag.fromSid, drop.toSid);
          else changed = reorderActive(drag.fromSid, drop.toSid, drop.mode === "after");
        } else if (canDeleteActiveDrop(clientX, clientY)) {
          // Only remove when clearly outside Active, after a real drag, with confirm.
          changed = removeActive(drag.fromSid);
        }
        // Else: cancel — short move / still near Active / hold-only → keep the slot.
      }
      if (ghost && ghost.parentNode) ghost.parentNode.removeChild(ghost);
      clearDropMarks(root);
      clearDragChrome(item);
      drag = null;
      if (changed) {
        suppressClick = true;
        suppressUiClick = true;
        render(openRef.sid);
        if (typeof window.ATH_onRoadmapReorder === "function") window.ATH_onRoadmapReorder();
        return;
      }
    }

    function onPointerMove(event) {
      if (!drag) return;
      if (drag.pointerId != null && event.pointerId != null && event.pointerId !== drag.pointerId) return;
      var dx = event.clientX - drag.startX;
      var dy = event.clientY - drag.startY;
      var dist2 = dx * dx + dy * dy;
      if (!drag.maxDist2 || dist2 > drag.maxDist2) drag.maxDist2 = dist2;
      if (!looksLikeBogusPointer(event.clientX, event.clientY)) {
        drag.lastX = event.clientX;
        drag.lastY = event.clientY;
      }
      if (!drag.armed) {
        // Touch hold not finished yet — cancel if the finger moves (let the page scroll).
        if (dist2 >= HOLD_CANCEL_PX2) {
          clearHoldTimer();
          clearDragChrome(drag.item);
          drag = null;
          window.removeEventListener("pointermove", onPointerMove, true);
          window.removeEventListener("pointerup", onPointerUp, true);
          window.removeEventListener("pointercancel", onPointerCancel, true);
        }
        return;
      }
      // Armed: claim the gesture so iOS cannot start page scroll mid-drag.
      if (event.cancelable) event.preventDefault();
      if (!drag.ghost) createDragGhost(event.clientX, event.clientY);
      if (!drag.active && dist2 >= 36) {
        drag.active = true;
        suppressClick = true;
        drag.item.classList.remove("is-drag-armed");
        drag.item.classList.add("is-dragging");
        document.body.classList.add("is-sorting-track");
      }
      placeGhost(event.clientX, event.clientY);
      // Until the drag is "active", only follow the finger — no drop/delete hints yet.
      if (!drag.active) return;
      clearDropMarks(root);
      drag.item.classList.add("is-dragging");
      document.body.classList.remove("is-drop-remove");
      if (drag.ghost) drag.ghost.classList.remove("is-drop-remove");
      var target = document.elementFromPoint(event.clientX, event.clientY);
      var over = target && target.closest ? target.closest(".track__item") : null;
      if (drag.fromPool === "bank" || drag.fromPool === "active") {
        var hint = resolveActiveDrop(root, event.clientX, event.clientY, drag.item);
        if (hint && hint.el) {
          if (hint.mode === "swap") {
            hint.el.classList.add(drag.fromPool === "bank" ? "is-drop-replace" : "is-drop-swap");
          } else if (hint.mode === "after") {
            hint.el.classList.add("is-drop-after");
          } else {
            hint.el.classList.add("is-drop-before");
          }
        } else if (drag.fromPool === "active") {
          if (canDeleteActiveDrop(event.clientX, event.clientY)) {
            document.body.classList.add("is-drop-remove");
            if (drag.ghost) drag.ghost.classList.add("is-drop-remove");
          }
        } else if (drag.fromPool === "bank" && !(over && root.contains(over) && over.getAttribute("data-pool") === "bank")) {
          document.body.classList.add("is-drop-remove");
          if (drag.ghost) drag.ghost.classList.add("is-drop-remove");
        }
      }
    }

    function abandonDrag() {
      if (!drag) return;
      clearHoldTimer();
      if (drag.ghost && drag.ghost.parentNode) drag.ghost.parentNode.removeChild(drag.ghost);
      clearDropMarks(root);
      clearDragChrome(drag.item);
      drag = null;
    }

    function onPointerUp(event) {
      window.removeEventListener("pointermove", onPointerMove, true);
      window.removeEventListener("pointerup", onPointerUp, true);
      window.removeEventListener("pointercancel", onPointerCancel, true);
      if (!drag) return;
      if (drag.pointerId != null && event.pointerId != null && event.pointerId !== drag.pointerId) return;
      clearHoldTimer();
      if (drag.active) finishDrag(event.clientX, event.clientY);
      else {
        // Armed hold without a real move — drop the early ghost and unlock.
        if (drag.ghost && drag.ghost.parentNode) drag.ghost.parentNode.removeChild(drag.ghost);
        clearDropMarks(root);
        clearDragChrome(drag.item);
        drag = null;
      }
      setTimeout(function () { suppressClick = false; suppressUiClick = false; }, 0);
    }

    function onPointerCancel(event) {
      window.removeEventListener("pointermove", onPointerMove, true);
      window.removeEventListener("pointerup", onPointerUp, true);
      window.removeEventListener("pointercancel", onPointerCancel, true);
      if (!drag) return;
      if (drag.pointerId != null && event.pointerId != null && event.pointerId !== drag.pointerId) return;
      // Browser took over (often page scroll on touch) — never treat as a delete drop.
      abandonDrag();
      setTimeout(function () { suppressClick = false; suppressUiClick = false; }, 0);
    }

    root.querySelectorAll(".track__item").forEach(function (item) {
      item.addEventListener("pointerdown", function (event) {
        if (event.button != null && event.button !== 0) return;
        if (event.target && event.target.closest && event.target.closest("a,[data-split-sid],[data-delete-bank],[data-duplicate-bank],[data-add-bank]")) return;
        if (item.classList.contains("is-bank-add")) return;
        var isTouch = event.pointerType === "touch";
        var captureEl = (event.target && event.target.closest && event.target.closest("button")) || item;
        drag = {
          item: item,
          captureEl: captureEl,
          bankFold: null,
          fromPool: item.getAttribute("data-pool"),
          fromSid: item.getAttribute("data-slot-id"),
          lessonId: item.getAttribute("data-lesson-id"),
          startX: event.clientX,
          startY: event.clientY,
          pointerId: event.pointerId,
          armed: !isTouch,
          holdTimer: null,
          active: false,
          maxDist2: 0,
          lastX: event.clientX,
          lastY: event.clientY,
          scrollLocked: false,
          scrollY: 0,
          ghost: null,
          offsetX: 0,
          offsetY: 0
        };
        if (isTouch) {
          drag.holdTimer = setTimeout(function () {
            if (!drag || drag.item !== item) return;
            armDrag();
          }, TOUCH_HOLD_MS);
        } else {
          armDrag();
        }
        window.addEventListener("pointermove", onPointerMove, { capture: true, passive: false });
        window.addEventListener("pointerup", onPointerUp, true);
        window.addEventListener("pointercancel", onPointerCancel, true);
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
    bindAdminTools(root);
  }

  function bindTrackClicks(root, role, state, here, openSid) {
    var openRef = { sid: openSid };
    root.querySelectorAll("[data-open-session]").forEach(function (button) {
      button.addEventListener("click", function () {
        openSessionDetail(root, role, state, here, button, openRef);
      });
    });
  }

  function todayCourseLabel(state) {
    var lesson = state ? find(state.session) : null;
    if (!lesson && sessions.length) lesson = lessonOf(sessions[0]);
    if (!lesson) return "Course";
    return courseName(normalizeCourse(lesson.course, lesson.lessonId || lesson.id));
  }

  function updateCourseTitle(state) {
    var label = todayCourseLabel(state);
    document.querySelectorAll("[data-course-title]").forEach(function (el) {
      el.textContent = label;
    });
  }

  function updateCurrentLabel(state) {
    var el = document.getElementById("current-label");
    if (!el) return;
    var lesson = find(state.session);
    if (!lesson) return;
    el.innerHTML = ui("Session " + lesson.n, "Buổi " + lesson.n) + " — " + nameHtml(lesson);
  }

  function bankSortToolbarHtml() {
    var html = '<div class="pool-sort" role="group" aria-label="' + esc(uiText("Sort sessions", "Sắp xếp buổi")) + '">';
    html += '<span class="pool-sort__label">' + ui("Sort", "Sắp xếp") + "</span>";
    html += '<button type="button" class="btn btn--small' + (bankSort === "course" ? "" : " btn--ghost") + '" data-bank-sort="course" aria-pressed="' + (bankSort === "course" ? "true" : "false") + '">' + ui("By course", "Theo khóa") + "</button>";
    html += '<button type="button" class="btn btn--small' + (bankSort === "abc" ? "" : " btn--ghost") + '" data-bank-sort="abc" aria-pressed="' + (bankSort === "abc" ? "true" : "false") + '">' + ui("A–Z", "A–Z") + "</button>";
    html += "</div>";
    return html;
  }

  function courseFilterHtml() {
    var html = '<label class="pool-course-filter">' + ui("Course", "Khóa") + ' <select data-bank-course-filter aria-label="' + esc(uiText("Show course", "Hiện khóa")) + '">';
    html += '<option value=""' + (bankCourseFilter ? "" : " selected") + ">" + esc(uiText("All courses", "Mọi khóa")) + "</option>";
    COURSES.forEach(function (course) {
      html += '<option value="' + esc(course.id) + '"' + (bankCourseFilter === course.id ? " selected" : "") + ">" + esc(course.name) + "</option>";
    });
    html += "</select></label>";
    return html;
  }

  function bankTrackHtml(list, role, state, openN, courseId, label) {
    var html = '<ol class="track track--twelve track--sortable track--bank" data-pool="bank" aria-label="' + esc(label) + '">';
    list.forEach(function (lesson) {
      html += cardHtml(lesson, role, state, openN, true, -1);
    });
    if (courseId) {
      html += '<li class="track__item is-bank is-bank-add" data-pool="bank"><button type="button" data-add-bank="' + esc(courseId) + '" aria-label="' + esc(uiText("Add session", "Thêm buổi")) + '">+ ' + ui("Add session", "Thêm buổi") + "</button></li>";
    }
    html += "</ol>";
    return html;
  }

  function bankPoolBodyHtml(role, state, openN) {
    var aria = uiText("Lesson bank. Click to view. Edit opens from Edit session. Drag onto Active to replace. Drag out to delete.", "Ngân hàng buổi. Bấm để xem. Sửa buổi mở từ nút Sửa buổi. Kéo vào danh sách đang dùng để thay. Kéo ra để xóa.");
    var addCourse = bankCourseFilter || "kids";
    var html = '<div class="pool-actions">';
    html += '<button type="button" class="btn btn--small" data-add-bank="' + esc(addCourse) + '">' + ui("Add session", "Thêm buổi") + "</button>";
    html += bankSortToolbarHtml();
    html += "</div>";
    if (bankSort === "abc") {
      var named = templates.slice().sort(function (a, b) {
        return String(a.name || "").localeCompare(String(b.name || ""), "en", { sensitivity: "base" });
      });
      html += bankTrackHtml(named, role, state, openN, "kids", aria);
      return html;
    }
    html += courseFilterHtml();
    COURSES.forEach(function (course) {
      if (bankCourseFilter && bankCourseFilter !== course.id) return;
      var list = templates.filter(function (lesson) { return lesson.course === course.id; });
      html += '<section class="bank-course" data-course="' + esc(course.id) + '">';
      html += '<h3 class="bank-course__title">' + esc(course.name) + ' <span class="bank-course__count">' + list.length + "</span></h3>";
      html += bankTrackHtml(list, role, state, openN, course.id, course.name + ". " + aria);
      html += "</section>";
    });
    return html;
  }

  function render(keepOpenSid) {
    var root = document.getElementById("roadmap-root");
    if (!root) return;
    var role = resolveRole();
    var canSort = role === "admin";
    var state = loadState();
    var next = find(Number(state.session) + 1);
    var here = fileName();
    var openLesson = null;
    if (keepOpenSid) {
      sessions.forEach(function (s) {
        if (s.sid === String(keepOpenSid)) openLesson = lessonOf(s);
      });
    }
    if (!openLesson) openLesson = find(state.session) || lessonOf(sessions[0]);
    var openN = openLesson ? openLesson.n : state.session;
    var openSid = openLesson ? openLesson.sid : "";

    updateCurrentLabel(state);
    updateCourseTitle(state);

    var html = "";
    html += '<p class="today-signal"><span class="today-signal__dot" aria-hidden="true"></span> ' + parentSentenceHtml(state) + "</p>";
    html += next
      ? '<p class="next-session"><span class="lang-en">Next: Session ' + next.n + " — " + esc(next.name || next.nameVi || "") + '.</span><span class="lang-vi">Tiếp theo: Buổi ' + next.n + " — " + esc(next.nameVi || next.name || "") + ".</span></p>"
      : '<p class="next-session">' + ui("This is the last session in " + todayCourseLabel(state) + ".", "Đây là buổi cuối của " + todayCourseLabel(state) + ".") + "</p>";
    if (role === "teacher") {
      html += '<p class="assign-note">' + ui("Today you teach only the assigned session: session " + state.session + ". Opening another session shows its full teacher guide. It does not change today’s lesson.", "Hôm nay bạn chỉ dạy buổi được giao: buổi " + state.session + ". Mở buổi khác chỉ để xem giáo án. Việc đó không đổi bài hôm nay.") + "</p>";
    }
    if (canSort && cfg.canSaveSheet) {
      html += '<p class="sheet-save"><button type="button" class="btn btn--small" data-save-sheet>' + ui("Save to Google Sheet", "Lưu vào Google Sheet") + '</button> <span data-save-sheet-status></span></p>';
    }
    if (canSort) {
      html += '<p class="pool-label">' + ui("Active", "Đang dùng") + " (" + sessions.length + ")</p>";
    }
    html += '<ol class="track track--twelve' + (canSort ? " track--sortable" : "") + '" data-pool="active" aria-label="' + esc(canSort ? uiText("Active sessions. Drag to reorder, replace from bank, or drag out to remove. Not capped at 12.", "Các buổi đang dùng. Kéo để sắp xếp, thay từ ngân hàng, hoặc kéo ra để bỏ. Không giới hạn 12.") : uiText("Active sessions", "Các buổi đang dùng")) + '">';
    sessions.forEach(function (slot, index) {
      var lesson = lessonOf(slot);
      if (!lesson) return;
      html += cardHtml(lesson, role, state, openN, false, index);
    });
    html += "</ol>";
    if (canSort) {
      if (viewingBankId || editingBankId) bankPoolOpen = true;
      html += '<details class="fold pool-bank"' + (bankPoolOpen ? " open" : "") + '>';
      html += "<summary>" + ui("Sessions", "Các buổi") + " (" + templates.length + ")</summary>";
      html += '<div class="fold__body">';
      html += bankPoolBodyHtml(role, state, openN);
      html += "</div></details>";
    }
    var detail = "";
    if (canSort && editingBankId && catalog[editingBankId]) {
      detail = bankEditHtml(catalog[editingBankId]);
    } else if (canSort && viewingBankId && catalog[viewingBankId]) {
      detail = templateGuideHtml(catalog[viewingBankId]);
    } else {
      detail = detailHtml(find(openN), role, state.session, here);
    }
    html += '<div data-session-detail>' + detail + "</div>";
    root.innerHTML = html;
    if (canSort) {
      bindSheetBackup(root);
      var bankFold = root.querySelector("details.pool-bank");
      if (bankFold) {
        bankFold.addEventListener("toggle", function () {
          bankPoolOpen = !!bankFold.open;
        });
      }
      bindAdminSort(root, role, state, here, openSid);
    } else bindTrackClicks(root, role, state, here, openSid);
    bindAfterClass();
  }

  function bindSheetBackup(root) {
    var btn = root.querySelector("[data-save-sheet]");
    if (!btn) return;
    btn.addEventListener("click", function () {
      var status = root.querySelector("[data-save-sheet-status]");
      btn.disabled = true;
      if (status) status.textContent = uiText("Saving…", "Đang lưu…");
      var url = String(cfg.restUrl || "").replace(/\/?$/, "/") + "ath-course-12/v1/sheet-backup";
      fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: { "X-WP-Nonce": cfg.restNonce || "" }
      }).then(function (res) {
        return res.json().then(function (body) {
          if (!res.ok || !body || body.ok === false) {
            throw new Error((body && body.message) || "sheet");
          }
          if (status) status.textContent = uiText("Saved", "Đã lưu") + " " + (body.date || "");
        });
      }).catch(function () {
        if (status) status.textContent = uiText("Could not save", "Không lưu được");
      }).then(function () {
        btn.disabled = false;
      });
    });
  }

  function bindAfterClass() {
    var root = document.getElementById("roadmap-root");
    if (!root) return;
    root.querySelectorAll(".after-class").forEach(function (block) {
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
            preview.alt = uiText("Preview of the photo for this note", "Xem trước ảnh của ghi chú này");
            preview.hidden = false;
          };
          reader.readAsDataURL(pic);
        });
      }
      if (!form) return;
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        var lessonId = block.getAttribute("data-after-lesson") || "";
        var lesson = catalog[lessonId] || { id: lessonId, lessonId: lessonId, name: "this session" };
        var labels = afterClassCriteria(lesson);
        var marks = [];
        var missing = false;
        ["a", "b", "c"].forEach(function (key, i) {
          var picked = form.querySelector('input[name="mark_' + key + '"]:checked');
          var labelEl = form.querySelector('[data-mark-label="' + key + '"]');
          if (!picked) missing = true;
          marks.push({
            label: labelEl ? labelEl.textContent : labels[i],
            stars: picked ? Number(picked.value) : 0
          });
        });
        if (missing) {
          if (status) status.textContent = uiText("Choose 1, 2, or 3 stars for each line before saving.", "Chọn 1, 2 hoặc 3 sao cho từng dòng trước khi lưu.");
          return;
        }
        var note = [];
        [
          ["done", "Done"],
          ["strength", "Worked"],
          ["fix", "To practice"],
          ["next", "Next time"]
        ].forEach(function (pair) {
          var input = form.querySelector('[name="' + pair[0] + '"]');
          var text = input ? String(input.value || "").trim() : "";
          if (text) note.push({ label: pair[1], text: text });
        });
        afterClassById[lessonId] = { marks: marks, note: note };
        saveAfterClass();
        if (status) status.textContent = uiText("Saved. The parent can see this After class note.", "Đã lưu. Phụ huynh xem được ghi chú sau buổi học.");
      });
    });
  }

  function bindLangMenu() {
    applyViewLang(readViewLang());
    document.querySelectorAll("[data-ath-lang-set]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        applyViewLang(btn.getAttribute("data-ath-lang-set"));
        if (!editingBankId) render();
      });
    });
  }

  function start() {
    bootPoolsAndGuides();
    bindLangMenu();
    render();
  }

  window.addEventListener("pagehide", function () {
    if (activeSaveTimer) persistActiveToServer();
  });

  Object.defineProperty(window, "ATH_SESSIONS", {
    get: function () {
      return sessions.map(lessonOf);
    },
    configurable: true
  });
  window.ATH_parentSentence = parentSentence;
  window.ATH_exampleHtml = function (n) { return exampleHtml(find(n)); };
  window.ATH_renderRoadmap = render;
  window.ATH_setToday = setToday;
  window.ATH_addActiveSlot = addActiveSlot;
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start);
  else start();
})();
