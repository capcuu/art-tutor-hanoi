import type { ArtworkExample, LocalizedString, SessionContent } from "./types";
import {
  artworkUrl,
  beaverDemoVideo,
  introVideoUrl,
  session2SampleUrls,
  session3DemoVideo,
  session3SampleUrls,
  session4DemoVideo,
  session4SampleUrls,
} from "./media";

export const courseMeta = {
  id: "global-canvas-2027",
  slug: "global-canvas",
  title: {
    vi: "Global Canvas 2027",
    en: "Global Canvas 2027",
  } satisfies LocalizedString,
  theme: {
    vi: "Kỹ sư sinh thái",
    en: "Ecosystem Engineers",
  } satisfies LocalizedString,
  tagline: {
    vi: "Xây dựng. Định hình. Phát triển.",
    en: "Build. Shape. Thrive. — ecosystem engineer species",
  } satisfies LocalizedString,
  organizer: {
    vi: "David Shepherd Wildlife Foundation (Anh)",
    en: "David Shepherd Wildlife Foundation (UK)",
  } satisfies LocalizedString,
  deadline: {
    vi: "Hạn nộp 16/2/2027, 23:59 theo giờ Vương quốc Anh",
    en: "Deadline 16 Feb 2027, 23:59 UK time",
  } satisfies LocalizedString,
  ages: {
    vi: "Dành cho học viên 6–16 tuổi",
    en: "For students aged 6–16",
  } satisfies LocalizedString,
  summary: {
    vi: "Nội dung buổi intro sẽ giúp học viên làm quen với khóa học. Sáu buổi tiếp theo sẽ hướng dẫn học viên từng bước thực hành xoay quanh chủ đề cuộc thi. Mỗi buổi bao gồm lần lượt các mục: Học lý thuyết - Xem ví dụ - Làm bài tập - Nộp bài - Giáo viên đánh giá.",
    en: "The intro session helps students get familiar with the course. The next six sessions guide students step by step through practice around the contest theme. Each session includes, in order: Learn the theory - View examples - Do the exercise - Submit work - Receive a teacher review.",
  } satisfies LocalizedString,
  heroImage: {
    url: artworkUrl("2026/04/Josue-1st-place-4-7-individual.jpg"),
    alt: {
      vi: "My Book of All Creatures — Josue, Global Canvas 2026",
      en: "My Book of All Creatures — Josue, Global Canvas 2026",
    } satisfies LocalizedString,
    credit: "Josue · Global Canvas 2026 · 1st, 4–7 Individual · The Book of Life · © artist / DSWF",
  },
  formUrls: {
    individual: "https://davidshepherd.org/individual-entry/",
    contest: "https://davidshepherd.org/wildlife-art/competitions/global-canvas/",
  },
};

export const uiCopy = {
  brand: { vi: "Art Tutor Hanoi", en: "Art Tutor Hanoi" },
  courseHome: { vi: "Trang khóa học", en: "Course home" },
  sessions: { vi: "Buổi học", en: "Sessions" },
  /** Singular label for sidebar / session chrome: "Session 1", not "Sessions 1". */
  sessionWord: { vi: "Buổi", en: "Session" },
  progress: { vi: "Tiến độ", en: "Progress" },
  of: { vi: "trên", en: "of" },
  deadlineLabel: { vi: "Hạn nộp", en: "Deadline" },
  agesLabel: { vi: "Độ tuổi", en: "Ages" },
  wildPhasesLine: {
    vi: "Nghiên cứu → Ký họa → Hoàn thiện → Nộp bài",
    en: "Research → Sketch → Refine → Submit",
  },
  openAction: { vi: "Mở", en: "Open" },
  termsLink: { vi: "Điều khoản cuộc thi", en: "Terms" },
  reviewed: { vi: "Đã chấm", en: "Reviewed" },
  languageAria: { vi: "Ngôn ngữ", en: "Language" },
  roleAria: { vi: "Vai trò", en: "Role" },
  unlocked: { vi: "đã mở", en: "unlocked" },
  locked: { vi: "Khóa — cần Đạt buổi trước", en: "Locked — pass the previous session" },
  continue: { vi: "Bắt đầu học", en: "Start learning" },
  start: { vi: "Bắt đầu Intro", en: "Start Intro" },
  intro: { vi: "Intro", en: "Intro" },
  introLabel: { vi: "Hướng dẫn sử dụng", en: "How to use" },
  introVideo: { vi: "Video hướng dẫn", en: "Intro video" },
  theory: { vi: "Lý thuyết", en: "Theory" },
  examples: { vi: "Ví dụ", en: "Example" },
  artworks: { vi: "Tranh mẫu", en: "Sample artwork" },
  exercise: { vi: "Bài tập", en: "Exercise" },
  upload: { vi: "Nộp bài", en: "Submit artwork" },
  uploadHint: {
    vi: "Chụp hoặc scan bài của buổi này (JPG, PNG, WebP, HEIC, chọn được nhiều ảnh). Tiến độ lưu trên trình duyệt của bạn.",
    en: "Photo or scan this session’s work (JPG, PNG, WebP, HEIC; multiple images allowed). Progress is saved in your browser.",
  },
  /** Session 2 "Nộp bài" hint only (other sessions keep uploadHint). */
  uploadHintSession2: {
    vi: "Chụp hoặc scan bài của buổi này (JPG, PNG, WebP, HEIC, chọn được nhiều ảnh)",
    en: "Take a photo or scan your work from this session (JPG, PNG, WebP, HEIC; multiple images supported)",
  },
  /** Session 1 text submit (quiz + description; no artwork upload). */
  session1Submit: { vi: "Nộp bài", en: "Submit" },
  session1SubmitHint: {
    vi: "Buổi 1 không cần nộp ảnh tranh. Hoàn thành quiz và phần mô tả ở trên, rồi bấm nộp. Bài nộp là câu trả lời quiz và mô tả.",
    en: "Session 1 does not need an artwork upload. Finish the quiz and descriptions above, then submit. Your submission is the quiz answers + description.",
  },
  session1SubmitButton: { vi: "Nộp bài", en: "Submit" },
  session1Resubmit: { vi: "Nộp lại", en: "Resubmit" },
  session1SubmitDisabled: {
    vi: "Điền đủ quiz và mô tả (câu 4–5) để mở nút nộp.",
    en: "Complete the quiz and descriptions (Q4–5) to enable submit.",
  },
  chooseFile: { vi: "Chọn ảnh", en: "Choose image" },
  replaceFile: { vi: "Đổi ảnh", en: "Replace image" },
  threadChooseImages: {
    vi: "Chọn ảnh (có thể chọn nhiều ảnh)",
    en: "Choose images (multiple allowed)",
  },
  threadAddImages: { vi: "Thêm ảnh", en: "Add more images" },
  threadRemoveImage: { vi: "Xóa", en: "Remove" },
  threadImageType: { vi: "Chỉ nhận ảnh JPG, PNG, WebP hoặc HEIC.", en: "Images only (JPG, PNG, WebP or HEIC)." },
  threadImageSize: { vi: "Mỗi ảnh tối đa 25MB.", en: "Each image max 25MB." },
  threadImageMax: { vi: "Tối đa 8 ảnh mỗi lần nộp.", en: "Max 8 images per submission." },
  threadImageRead: { vi: "Không đọc được ảnh.", en: "Couldn't read that image." },
  threadAttachFeedback: {
    vi: "Đính kèm ảnh góp ý / bài sửa",
    en: "Attach feedback images",
  },
  threadTeacherImages: { vi: "Ảnh góp ý của giáo viên", en: "Teacher feedback images" },
  lightboxClose: { vi: "Đóng", en: "Close" },
  lightboxPrev: { vi: "Trước", en: "Previous" },
  lightboxNext: { vi: "Sau", en: "Next" },
  /** Session 2 thread: idea text posted with each artwork update. */
  session2IdeaLabel: {
    vi: "Mô tả ý tưởng",
    en: "Describe your idea",
  },
  session2IdeaPlaceholder: {
    vi: "Ví dụ: Con hải ly đang xây đập trên dòng sông, giúp cả khu rừng có thêm nước.",
    en: "Example: A beaver building a dam on the river so the whole forest gets more water.",
  },
  session2Update: { vi: "Cập nhật", en: "Update" },
  session2NeedImage: {
    vi: "Chọn ảnh bài vẽ trước khi cập nhật.",
    en: "Choose your artwork images before updating.",
  },
  session2RemoveImage: { vi: "Bỏ ảnh", en: "Remove image" },
  session2Student: { vi: "Học sinh", en: "Student" },
  session2PostComment: { vi: "Gửi nhận xét", en: "Post comment" },
  session2EditComment: { vi: "Sửa", en: "Edit" },
  session2Cancel: { vi: "Hủy", en: "Cancel" },
  session2WaitingComment: {
    vi: "Đang chờ giáo viên nhận xét",
    en: "Waiting for teacher comment",
  },
  session2TeacherCommented: {
    vi: "Giáo viên đã nhận xét",
    en: "Teacher commented",
  },
  session2StorageFull: {
    vi: "Không lưu được vì bộ nhớ trình duyệt đã đầy. Bớt ảnh hoặc chọn ảnh nhỏ hơn.",
    en: "Couldn't save because browser storage is full. Remove some images or choose smaller ones.",
  },
  session2ServerPending: {
    vi: "Chưa lưu được lên máy chủ, bài vẫn lưu trên trình duyệt này.",
    en: "Couldn't save to the server yet. This post is still saved in this browser.",
  },
  session2ServerCommentPending: {
    vi: "Chưa lưu được nhận xét lên máy chủ, nhận xét vẫn lưu trên trình duyệt này.",
    en: "Couldn't save the comment to the server yet. It is still saved in this browser.",
  },
  threadLoading: {
    vi: "Đang tải bài nộp…",
    en: "Loading submissions…",
  },
  threadGradeServerFailed: {
    vi: "Chưa lưu được lên máy chủ. Thử lại.",
    en: "Couldn't save to the server. Please try again.",
  },
  threadUsername: { vi: "Tên đăng nhập", en: "Username" },
  threadPassword: { vi: "Mật khẩu", en: "Password" },
  threadSignIn: { vi: "Đăng nhập", en: "Sign in" },
  threadSignOut: { vi: "Đăng xuất", en: "Sign out" },
  threadHello: { vi: "Xin chào,", en: "Hello," },
  threadSignInFailed: {
    vi: "Sai tên đăng nhập hoặc mật khẩu.",
    en: "Wrong username or password.",
  },
  threadTeacherBeforeLink: {
    vi: "Xem bài của từng học sinh ở trang",
    en: "See each student's work on the",
  },
  threadTeacherLink: { vi: "Giáo viên", en: "Teacher page" },
  threadAddStudent: { vi: "Thêm học sinh", en: "Add student" },
  threadAdd: { vi: "Thêm", en: "Add" },
  threadStudentName: { vi: "Tên học viên", en: "Student name" },
  threadStudentNameHint: { vi: "VD: Nguyễn Minh Anh", en: "e.g. Minh Anh" },
  threadStudentNameOptional: { vi: "(không bắt buộc)", en: "(optional)" },
  threadAdded: { vi: "Đã thêm học sinh.", en: "Student added." },
  threadUsernameTaken: {
    vi: "Tên đăng nhập này đã có.",
    en: "That username is already used.",
  },
  threadUsernameInvalid: {
    vi: "Tên đăng nhập cần 2–40 ký tự: chữ, số, dấu chấm, gạch dưới hoặc gạch ngang.",
    en: "Username must be 2–40 characters: letters, numbers, dot, underscore, or hyphen.",
  },
  threadPasswordMissing: { vi: "Nhập mật khẩu.", en: "Enter a password." },
  threadStudentList: { vi: "Học sinh hiện có", en: "Current students" },
  threadAgeGroup: { vi: "Bảng tuổi", en: "Age group" },
  threadAgeFailed: {
    vi: "Chưa lưu được bảng tuổi.",
    en: "Couldn't save the age group.",
  },
  threadNoPosts: { vi: "Chưa nộp bài.", en: "No posts yet." },
  threadNotGraded: { vi: "Chưa chấm", en: "Not graded" },
  threadLoadFailed: {
    vi: "Chưa tải được bài từ máy chủ.",
    en: "Couldn't load submissions from the server.",
  },
  introConsentTitle: {
    vi: "Xác nhận sử dụng hình ảnh bài vẽ",
    en: "Artwork Usage Permission",
  },
  introConsentBody: {
    vi: "Art Tutor Hanoi có thể sử dụng hình ảnh bài vẽ của học viên làm tư liệu giới thiệu trên website và mạng xã hội của lớp (không hiển thị thông tin liên hệ cá nhân). Phụ huynh vui lòng chọn một mục bên dưới để bắt đầu Buổi 1:",
    en: "Art Tutor Hanoi may share photos of the student's artwork as showcase and educational material on our website and social media (no personal contact details shown). Please choose an option below to start Session 1:",
  },
  introConsentAgree: { vi: "Đồng ý", en: "Agree" },
  introConsentAgreeDetail: {
    vi: "Đồng ý cho Art Tutor Hanoi sử dụng hình ảnh bài vẽ trên website và mạng xã hội.",
    en: "Yes, Art Tutor Hanoi may share photos of the student's artwork on its website and social media.",
  },
  introConsentDisagree: { vi: "Không đồng ý", en: "Do not agree" },
  introConsentDisagreeDetail: {
    vi: "Không đồng ý sử dụng hình ảnh bài vẽ ngoài lớp học.",
    en: "No, please keep the student's artwork private to the class.",
  },
  introConsentSaving: { vi: "Đang lưu…", en: "Saving…" },
  introConsentSaved: { vi: "Đã lưu", en: "Saved" },
  introConsentSavedLocal: {
    vi: "lưu trên máy này",
    en: "saved on this device",
  },
  introConsentOpenSession1: { vi: "Mở Buổi 1", en: "Open Session 1" },
  introConsentSaveFailed: {
    vi: "Chưa lưu được xác nhận. Thử lại.",
    en: "Couldn't save this confirmation. Please try again.",
  },
  introConsentNeedSignIn: {
    vi: "Đăng nhập tài khoản học viên để lưu xác nhận.",
    en: "Sign in with a student account to save this confirmation.",
  },
  introConsentSignInHint: {
    vi: "Đăng nhập tài khoản học viên để lưu lựa chọn. Nếu chưa có tài khoản hoặc máy chủ không dùng được, lựa chọn của bạn vẫn được lưu trên máy này.",
    en: "Sign in with a student account to save this choice. If you have no account or the server is unavailable, your choice is still saved on this device.",
  },
  introContactTitle: { vi: "Liên hệ để đăng ký", en: "Contact to register" },
  homeLoginTitle: { vi: "Đăng nhập học viên", en: "Student sign in" },
  homeLoginHint: {
    vi: "Đăng nhập tài khoản học viên để mở các buổi học và nộp bài.",
    en: "Sign in with your student account to open the sessions and submit your work.",
  },
  homeAuthChecking: { vi: "Đang kiểm tra đăng nhập…", en: "Checking sign-in…" },
  introContactWhatsapp: { vi: "Nhắn tin qua WhatsApp", en: "Message us on WhatsApp" },
  introContactZalo: { vi: "Nhắn tin qua Zalo", en: "Message us on Zalo" },
  introContactKakao: { vi: "Gọi qua KakaoTalk: (+84) 98 828 8302", en: "KakaoTalk via phone: (+84) 98 828 8302" },
  mediaConsentAgree: { vi: "Được đăng ảnh", en: "Media: OK" },
  mediaConsentDisagree: { vi: "Không đăng ảnh", en: "Media: No" },
  mediaConsentUnset: { vi: "Chưa xác nhận ảnh", en: "Media: Unset" },
  waitingReview: { vi: "Đang chờ giáo viên xem", en: "Waiting for teacher review" },
  passed: { vi: "Đạt — buổi sau đã mở", en: "Pass — next session unlocked" },
  failed: { vi: "Chưa đạt — sửa và nộp lại", en: "Not yet — revise and resubmit" },
  teacherComment: { vi: "Nhận xét giáo viên", en: "Teacher comment" },
  yourWork: { vi: "Bài đã nộp", en: "Your submission" },
  roleLearner: { vi: "Học viên", en: "Learner" },
  roleTeacher: { vi: "Giáo viên", en: "Teacher" },
  demoNote: {
    vi: "Đổi vai trò Học viên / Giáo viên để nộp bài và chấm trên máy này.",
    en: "Switch Learner / Teacher to submit and grade on this device.",
  },
  teacherQueue: { vi: "Hàng chờ chấm", en: "Review queue" },
  teacherEmpty: {
    vi: "Chưa có bài chờ chấm. Nộp bài ở chế độ Học viên trước.",
    en: "No submissions waiting. Submit as Learner first.",
  },
  pass: { vi: "Đạt", en: "Pass" },
  fail: { vi: "Chưa đạt", en: "Fail" },
  commentPlaceholder: {
    vi: "Nhận xét ngắn cho học viên…",
    en: "Short comment for the learner…",
  },
  saveGrade: { vi: "Lưu đánh giá", en: "Save grade" },
  resetDemo: { vi: "Đặt lại demo", en: "Reset demo" },
  nextSession: { vi: "Buổi tiếp theo", en: "Next session" },
  prevSession: { vi: "Buổi trước", en: "Previous session" },
  checklist: { vi: "Danh mục cần hoàn thành:", en: "Checklist to complete:" },
  sampleData: {
    vi: "Global Canvas 2027 · Kỹ sư sinh thái",
    en: "Global Canvas 2027 · Ecosystem Engineers",
  },
  credit: { vi: "Nguồn", en: "Credit" },
  factsTitle: { vi: "Thông tin kỳ thi", en: "Contest facts" },
  openContest: { vi: "Trang ban tổ chức", en: "Organizer page" },
  openForm: { vi: "Form cá nhân", en: "Individual form" },
  ageBands: {
    // Studio curriculum keys map to Global Canvas contest age groups in the UI.
    "6-9": { vi: "4–7 tuổi", en: "4–7 years" },
    "10-14": { vi: "8–11 tuổi", en: "8–11 years" },
    "15-18": { vi: "12–16 tuổi", en: "12–16 years" },
  },
  phases: {
    research: { vi: "Nghiên cứu", en: "Research" },
    create: { vi: "Ký họa", en: "Sketch" },
    reflect: { vi: "Hoàn thiện", en: "Refine" },
    submit: { vi: "Nộp bài", en: "Submit" },
  },
  statusLabels: {
    none: { vi: "Chưa nộp", en: "Not submitted" },
    pending: { vi: "Chờ chấm", en: "Pending" },
    pass: { vi: "Đạt", en: "Pass" },
    fail: { vi: "Chưa đạt", en: "Fail" },
  },
  bookingButton: { vi: "Đặt lịch", en: "Book" },
  bookingTitle: { vi: "Đặt lịch gặp giáo viên", en: "Book a teacher session" },
  bookingButtonHint: {
    vi: "Đặt trước tối thiểu 24 giờ",
    en: "Book at least 24 hours in advance",
  },
  bookingParentNote: {
    vi: "Mỗi buổi 20 phút · Đặt trước tối thiểu 24 giờ · Với học viên 4–7 tuổi, phụ huynh nên ngồi nghe 5 phút cuối.",
    en: "20 min per call · Book at least 24h in advance · For ages 4–7, a parent should join the last 5 minutes.",
  },
  bookingFlexibleHint: {
    vi: "Gợi ý: dùng 2 lượt này ở Buổi 1–2 để chốt ý tưởng và Buổi 3–4 để duyệt bố cục/nét trước khi lên màu.",
    en: "Tip: use these 2 calls in Sessions 1–2 to settle the idea, and Sessions 3–4 to check layout before color.",
  },
  bookingFlexibleFull: {
    vi: "Bạn đã dùng hết 2 lượt trao đổi cho Buổi 1–5. 1 lượt còn lại được giữ riêng cho buổi duyệt bài bắt buộc ở Buổi 6.",
    en: "You've used both flexible slots for Sessions 1–5. Your remaining slot is reserved for the mandatory Session 6 review.",
  },
  bookingSession6Full: {
    vi: "Lượt duyệt Buổi 6 đã được đặt. Hủy lịch đó trước giờ hẹn nếu bạn cần đặt lại.",
    en: "The Session 6 review is already booked. Cancel it before it starts if you need to rebook.",
  },
  bookingSession6Title: {
    vi: "Gặp giáo viên duyệt bài (bắt buộc trước khi gửi thi)",
    en: "Teacher review (required before you submit)",
  },
  bookingNotBooked: { vi: "Chưa đặt lịch", en: "Not booked" },
  bookingSession6Cta: { vi: "Đặt lịch duyệt Buổi 6", en: "Book the Session 6 review" },
  bookingNote: {
    vi: "Chọn ngày và khung giờ phù hợp (đặt trước tối thiểu 24 giờ). Nộp ảnh bài mới nhất trên khóa học trước giờ hẹn để giáo viên xem trước.",
    en: "Pick a date and time slot (at least 24 hours in advance). Please upload your latest artwork on the LMS before the call.",
  },
  bookingClose: { vi: "Đóng", en: "Close" },
  bookingStepDate: { vi: "Chọn ngày", en: "Choose a date" },
  bookingStepTime: { vi: "Chọn khung giờ", en: "Choose a time" },
  bookingStepInfo: { vi: "Thông tin ngắn", en: "Short details" },
  bookingMinutes: { vi: "phút mỗi buổi", en: "minutes each" },
  bookingName: { vi: "Tên học viên", en: "Student name" },
  bookingLesson: { vi: "Đang học buổi nào", en: "Current lesson" },
  bookingLessonPlaceholder: { vi: "Chọn buổi", en: "Select a lesson" },
  bookingTopic: { vi: "Nội dung cần hỏi / nhờ sửa", en: "What to ask or revise" },
  bookingTopicOptional: { vi: "không bắt buộc", en: "optional" },
  bookingContact: {
    vi: "Zalo / WhatsApp hoặc email phụ huynh",
    en: "Parent Zalo, WhatsApp, or email",
  },
  bookingConfirm: { vi: "Xác nhận đặt lịch", en: "Confirm booking" },
  bookingYours: { vi: "Lịch hẹn của bạn", en: "Your bookings" },
  bookingStatusPending: {
    vi: "Chờ giáo viên xác nhận",
    en: "Waiting for teacher confirmation",
  },
  bookingStatusConfirmed: { vi: "Đã xác nhận", en: "Confirmed" },
  bookingCancel: { vi: "Hủy lịch", en: "Cancel booking" },
  bookingJoin: { vi: "Vào phòng học", en: "Join the room" },
  bookingTaken: { vi: "Đã đặt", en: "Booked" },
  bookingTooSoon: { vi: "Chưa đủ 24 giờ", en: "Under 24 hours" },
  bookingTeacherTitle: { vi: "Lịch hẹn online", en: "Online bookings" },
  bookingTeacherEmpty: {
    vi: "Chưa có học viên đặt lịch.",
    en: "No learner bookings yet.",
  },
  bookingMeetPlaceholder: {
    vi: "Dán link Google Meet hoặc Zoom",
    en: "Paste a Google Meet or Zoom link",
  },
  bookingTeacherConfirm: { vi: "Xác nhận lịch", en: "Confirm session" },
  bookingTeacherUpdate: { vi: "Cập nhật link", en: "Update link" },
  bookingErrName: { vi: "Nhập tên học viên.", en: "Enter the student name." },
  bookingErrContact: {
    vi: "Nhập Zalo, WhatsApp hoặc email.",
    en: "Enter Zalo, WhatsApp, or an email.",
  },
  bookingErrLesson: { vi: "Chọn buổi đang học.", en: "Select the current lesson." },
  bookingErrSlot: { vi: "Chọn ngày và khung giờ.", en: "Pick a date and a time slot." },
  bookingErrTaken: {
    vi: "Khung giờ này đã được đặt.",
    en: "This slot is already booked.",
  },
  bookingErrSoon: {
    vi: "Khung giờ này cách hiện tại dưới 24 giờ.",
    en: "This slot is less than 24 hours away.",
  },
  bookingErrLink: { vi: "Dán link http hoặc https.", en: "Paste an http or https link." },
  chatButton: { vi: "Chat với giáo viên", en: "Chat with Teacher" },
  chatTitle: { vi: "Chat với giáo viên", en: "Chat with Teacher" },
  chatClose: { vi: "Đóng", en: "Close" },
  chatSignInHint: {
    vi: "Đăng nhập bằng tài khoản học viên để nhắn với giáo viên.",
    en: "Sign in with your student account to message the teacher.",
  },
  chatPlaceholder: { vi: "Nhắn cho giáo viên…", en: "Message your teacher…" },
  chatSend: { vi: "Gửi", en: "Send" },
  chatEmpty: {
    vi: "Chưa có tin nhắn. Gửi câu hỏi cho giáo viên.",
    en: "No messages yet. Send your teacher a question.",
  },
  chatWelcomeLabel: { vi: "Cô giáo", en: "Teacher" },
  chatWelcome: {
    vi: "Có thắc mắc về bài học hoặc bài vẽ thì nhắn tại đây. Giáo viên trả lời trong khoảng 1–2 tiếng (giờ làm việc tại Việt Nam).",
    en: "Hi! If you have any questions about the lesson or your artwork, feel free to message me here. I'll reply within 1–2 hours (Vietnam working hours).",
  },
  chatYou: { vi: "Bạn", en: "You" },
  chatTeacher: { vi: "Giáo viên", en: "Teacher" },
  chatFailed: { vi: "Không gửi được. Thử lại.", en: "Couldn't send. Try again." },
  chatRate: {
    vi: "Bạn gửi hơi nhanh. Đợi một chút rồi thử lại.",
    en: "That's a bit fast. Wait a moment and try again.",
  },
  chatLoadFailed: {
    vi: "Chưa tải được tin nhắn.",
    en: "Couldn't load messages.",
  },
  chatContextLabel: { vi: "Đang xem", en: "Viewing" },
  chatContextHome: { vi: "Trang chủ", en: "Home" },
  chatContextResources: { vi: "Thư viện tài liệu", en: "Resources" },
  chatContextGallery: { vi: "Phòng tranh", en: "Gallery" },
  chatContextTeacher: { vi: "Trang giáo viên", en: "Teacher page" },
  chatContextOther: { vi: "Trang này", en: "This page" },
  teacherChatTitle: { vi: "Chat với học viên", en: "Student Chat" },
  teacherChatEmpty: {
    vi: "Chưa có học viên nhắn tin.",
    en: "No student messages yet.",
  },
  teacherChatPick: {
    vi: "Chọn một học viên để xem hội thoại.",
    en: "Pick a student to read the conversation.",
  },
  teacherChatPlaceholder: { vi: "Trả lời học viên…", en: "Reply to the student…" },
  teacherChatSend: { vi: "Gửi", en: "Send" },
  chatUnread: { vi: "Mới", en: "New" },
} as const;

export const checklist: LocalizedString[] = [
  {
    vi: "Học và làm bài đầy đủ toàn bộ 6 buổi trong khóa này.",
    en: "Study and complete all 6 sessions in this course.",
  },
  {
    vi: "Sau buổi đánh giá cuối cùng, chọn một bài hoàn thiện để gửi.",
    en: "After the final review session, choose one finished piece to submit.",
  },
  {
    vi: "Chụp hoặc scan tranh rõ ràng, đủ sáng (chú ý không có phần học viên cầm tranh).",
    en: "Photograph or scan the artwork clearly and with good lighting (make sure the student holding the artwork is not in the photo).",
  },
  {
    vi: "Không dùng AI tạo tranh, bài phải do học viên làm, không gửi tranh thật.",
    en: "Do not use AI to create the artwork; the work must be made by the student; do not send the physical artwork.",
  },
  {
    vi: "Điền đầy đủ thông tin: Họ tên, tuổi (tính tới ngày gửi 16/2/2027), quốc tịch, tên bài, chất liệu...",
    en: "Fill in all details: full name, age (as of the submission date 16 Feb 2027), nationality, artwork title, medium...",
  },
  {
    vi: "Phụ huynh gửi hồ sơ lên trang web chính thức của ban tổ chức hoặc ủy quyền qua Art Tutor trước 06:59 ngày 17/2/2027 (theo giờ Việt Nam).",
    en: "Parents submit the entry on the organizer's official website, or authorize Art Tutor to submit it, before 06:59 on 17 Feb 2027 (Vietnam time).",
  },
];

/** Official contest + studio class rules (Intro). */
export const introContestRules: LocalizedString[] = [
  {
    vi: "Không dùng AI tạo hoặc hoàn thiện tranh dự thi.",
    en: "No AI to create or finish contest artwork.",
  },
  {
    vi: "Bài phải là sáng tạo gốc của trẻ — không chép tranh mẫu / tranh thắng cuộc.",
    en: "Artwork must be the child’s original work — do not copy samples or winners.",
  },
  {
    vi: "Cuộc thi dành cho học viên 6–16 tuổi (tính tuổi tại ngày 16/2/2027).",
    en: "The contest is for students aged 6–16 (age calculated on 16 Feb 2027).",
  },
  {
    vi: "Chỉ nộp ảnh/scan online — không gửi tranh bản cứng cho DSWF.",
    en: "Online photo/scan only — do not mail physical artwork to DSWF.",
  },
  {
    vi: "Đọc và đồng ý điều khoản cuộc thi trên trang Global Canvas trước khi gửi.",
    en: "Read and accept the Global Canvas Terms & conditions before entering.",
  },
];

export const introClassRules: LocalizedString[] = [
  {
    vi: "Không can nét / tô đè làm bài nộp lớp hoặc thi.",
    en: "No tracing for class or contest submissions.",
  },
  {
    vi: "Người lớn không vẽ thay trẻ — chỉ hỗ trợ dụng cụ, an toàn, và chụp ảnh.",
    en: "Adults must not draw for the child — only help with materials, safety, and photos.",
  },
];

/** @deprecated Use judgingCriteriaFromHub in lib/resources.ts (T&C 11). */
export const judgingCriteria: LocalizedString[] = [
  { vi: "Chất lượng kỹ thuật", en: "Technical quality" },
  { vi: "Bố cục", en: "Composition" },
  {
    vi: "Diễn giải thông minh chủ đề",
    en: "Intelligent theme interpretation",
  },
  { vi: "Sáng tạo", en: "Creativity" },
];

export const session6Frames = {
  aboutArtist: {
    title: { vi: "Giới thiệu tác giả", en: "About the Artist" },
    body: {
      vi: "Họ tên (như trên form), tuổi tại 16/2/2027, quốc tịch, lớp. Một câu: vì sao chọn kỹ sư này.",
      en: "Name (as on the form), age on 16 Feb 2027, nationality, class/studio. One sentence: why this engineer species.",
    },
  },
  aboutArtwork: {
    title: { vi: "Giới thiệu tác phẩm", en: "About the Artwork" },
    body: {
      vi: "Tên bài, chất liệu, kích thước gần đúng. Một câu: hành động xây/sửa môi trường trong tranh.",
      en: "Title, medium, approx. size. One sentence: the building/shaping action in the picture.",
    },
  },
} as const;

/** Student-facing Session 6 flow — no self-scoring. */
export const session6StudentSteps: LocalizedString[] = [
  {
    vi: "Bước 1. Học sinh hoàn thiện bài theo hướng dẫn của buổi, không tự đánh giá.",
    en: "Step 1. Finish the artwork from the session guidance — do not self-score.",
  },
  {
    vi: "Bước 2. Giáo viên kiểm tra và chấm theo thang riêng của giáo viên (ý đề, bố cục, màu/chất liệu, kỹ thuật), có đối chiếu với 4 tiêu chí của ban giám khảo (kỹ thuật, bố cục, diễn giải chủ đề thông minh, sáng tạo), rồi ghi góp ý cần sửa.",
    en: "Step 2. The teacher reviews and grades on the teacher scale (idea, composition, color/medium, craft), cross-checks the official 4 criteria (technical quality, composition, intelligent theme interpretation, creativity), then notes what to fix.",
  },
  {
    vi: "Bước 3. Học sinh sửa theo góp ý; giáo viên duyệt bài cuối và chụp/scan tranh.",
    en: "Step 3. The learner revises from feedback; the teacher approves the final piece and photos/scans it.",
  },
  {
    vi: "Bước 4. Phụ huynh nộp qua form cá nhân https://davidshepherd.org/individual-entry/ ; hạn chính thức 23:59 16/2/2027 giờ Anh (06:59 17/2/2027 giờ Việt Nam); khuyến nghị nộp sớm hơn khoảng 1 tuần.",
    en: "Step 4. A parent submits via the individual form https://davidshepherd.org/individual-entry/ ; official deadline 23:59 16 Feb 2027 UK time (06:59 17 Feb 2027 Vietnam time); submit about a week earlier if possible.",
  },
];

export const session6TeacherFeedbackNote: LocalizedString = {
    vi: "Giáo viên sẽ xem bài và góp ý.",
  en: "Your teacher will review your artwork and give you feedback.",
};

/** Teacher scale for Session 6 — keep wording; do not replace with official criteria. */
export const session6TeacherScale: LocalizedString[] = [
  { vi: "Ý đề", en: "Idea" },
  { vi: "Bố cục", en: "Composition" },
  { vi: "Màu/chất liệu", en: "Color/medium" },
  { vi: "Kỹ thuật", en: "Craft / technique" },
];

export const session6TeacherReviewCopy = {
  title: {
    vi: "Chấm bài Buổi 6",
    en: "Session 6 review",
  } satisfies LocalizedString,
  officialHeading: {
    vi: "4 tiêu chí chính thức (ban giám khảo)",
    en: "Official 4 judging criteria",
  } satisfies LocalizedString,
  scaleHeading: {
    vi: "Thang chấm của giáo viên",
    en: "Teacher grading scale",
  } satisfies LocalizedString,
  scaleNote: {
    vi: "Chấm theo thang này, có đối chiếu 4 tiêu chí chính thức, rồi ghi góp ý cần sửa.",
    en: "Grade on this scale, cross-check the official 4 criteria, then write revision notes.",
  } satisfies LocalizedString,
  hubHint: {
    vi: "có mục tài liệu chỉ dành cho giáo viên.",
    en: "includes teacher-only resource links.",
  } satisfies LocalizedString,
};

const session2SampleArtworks: ArtworkExample[] = [
  {
    url: session2SampleUrls.buffalo,
    alt: {
      vi: "Ký họa chì: ba con trâu",
      en: "Pencil sketch: three buffaloes",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
  {
    url: session2SampleUrls.buffaloDragonfly,
    alt: {
      vi: "Ký họa chì: trâu với chuồn chuồn trên sừng",
      en: "Pencil sketch: buffalo with a dragonfly on its horn",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
  {
    url: session2SampleUrls.horses,
    alt: {
      vi: "Ký họa chì: ngựa",
      en: "Pencil sketch: horses",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
  {
    url: session2SampleUrls.beaver,
    alt: {
      vi: "Ký họa chì: hải ly",
      en: "Pencil sketch: beaver",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
];

const session3SampleArtworks: ArtworkExample[] = [
  {
    url: session3SampleUrls.lineDrawing,
    alt: {
      vi: "Bản nét chì: hai chú hải ly gặm cây và đắp đập trong rừng thông",
      en: "Pencil line drawing: two beavers gnawing trees and building a dam in a pine forest",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
  {
    url: session3SampleUrls.compositionCloseup,
    alt: {
      vi: "Phác bố cục cận cảnh: hai chú hải ly bên thân cây và khúc gỗ",
      en: "Close-up composition sketch: two beavers by a tree trunk and logs",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
  {
    url: session3SampleUrls.compositionStream,
    alt: {
      vi: "Phác bố cục: hải ly gặm gỗ bên dòng suối và rừng thông",
      en: "Composition sketch: beaver gnawing wood by a stream and pine forest",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
  {
    url: session3SampleUrls.compositionValues,
    alt: {
      vi: "Phác bố cục mảng sáng tối: ba chú hải ly dưới tán cây",
      en: "Value composition sketch: three beavers under trees",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
];

const session4SampleArtworks: ArtworkExample[] = [
  {
    url: session4SampleUrls.colorBlocking,
    alt: {
      vi: "Tranh mẫu Bài 4: tô màu chì cho bức hai chú hải ly đắp đập bên suối trong rừng",
      en: "Session 4 sample: colored-pencil painting of two beavers building a dam by a forest stream",
    },
    credit: "",
    ageGroup: "all",
    note: { vi: "", en: "" },
  },
];

export const sessions: SessionContent[] = [
  {
    id: "session-intro",
    number: 0,
    slug: "intro",
    isIntro: true,
    videoUrl: introVideoUrl,
    title: {
      vi: "Cách học:",
      en: "How this course works",
    },
    subtitle: {
      vi: "Đọc lý thuyết và thực hành → Nộp bài vẽ → Giáo viên đánh giá → Sửa lại (nếu chưa đạt) / Mở buổi tiếp (nếu đạt).",
      en: "Read theory and practice → Submit artwork → Teacher review → Revise (if not yet passed) / Unlock next session (if passed).",
    },
    homeLabel: {
      vi: "Làm quen cách học và sử dụng hệ thống trang web",
      en: "Get familiar with how to learn and use the website",
    },
    wildPhases: [],
    note: {
      vi: "Đọc cách học, xác nhận quyền sử dụng hình ảnh bài vẽ, rồi Buổi 1 mở ngay.",
      en: "Read how the course works, confirm artwork usage permission, then Session 1 opens immediately.",
    },
    theory: [
      {
        vi: "Thanh bên trái có mục Intro và buổi 1–6. Chấm màu hiển thị trạng thái: mở / chờ chấm / Đạt / Chưa đạt / khóa.",
        en: "The left sidebar lists Intro and Sessions 1–6. The colored dots show the status: open / pending / Pass / Fail / locked.",
      },
      {
        vi: "Mở một buổi để đọc lý thuyết, ví dụ và bài tập. Buổi Intro kết thúc bằng xác nhận sử dụng hình ảnh bài vẽ.",
        en: "Open a session to read the theory, examples and exercises. The Intro session ends with confirming artwork usage permission.",
      },
      {
        vi: "Các buổi sau: học viên nộp bài, trạng thái chuyển sang Chờ chấm.",
        en: "Later sessions: the learner submits their work and the status changes to Pending review.",
      },
      {
        vi: "Giáo viên: chọn Đạt hoặc Chưa đạt và ghi nhận xét ngắn. Đạt mới mở buổi tiếp. Chưa đạt thì sửa và nộp lại.",
        en: "Teacher: choose Pass or Fail and write a short comment. Only a Pass unlocks the next session. If not passed, revise and resubmit.",
      },
      {
        vi: "VI/EN đổi ngôn ngữ. Thư viện tài liệu và Phòng tranh tham khảo nằm dưới danh sách mỗi buổi.",
        en: "VI/EN switches the language. The Resources library and Reference Gallery are below each session's list.",
      },
    ],
    examples: {
      vi: "Đọc cách học trên trang này, rồi xác nhận quyền sử dụng hình ảnh bài vẽ. Buổi 1 mở ngay sau khi xác nhận.",
      en: "Read how the course works on this page, then confirm artwork usage permission. Session 1 opens immediately after you confirm.",
    },
    exercise: {
      vi: "Đọc cách học → xác nhận quyền sử dụng hình ảnh bài vẽ → Buổi 1 mở ngay.",
      en: "Read how the course works → confirm artwork usage permission → Session 1 opens immediately.",
    },
    difficulty: {
      vi: "Đọc hết Intro và xác nhận quyền sử dụng hình ảnh. Không cần giáo viên chấm để mở Buổi 1.",
      en: "Read Intro through and confirm artwork usage permission. Session 1 opens without teacher grading.",
    },
    artworks: [],
  },
  {
    id: "session-1",
    number: 1,
    slug: "theme-research",
    title: {
      vi: "Nghiên cứu, phát triển ý tưởng",
      en: "Theme research & idea development",
    },
    subtitle: {
      vi: "Chọn ý tưởng cho đề tài kỹ sư sinh thái",
      en: "Choose an idea for the Ecosystem Engineers theme",
    },
    homeLabel: {
      vi: "Tìm và chọn lọc tài liệu tham khảo, ghi chú ý tưởng",
      en: "Find and select references, note down ideas",
    },
    wildPhases: ["research"],
    note: {
      vi: "Ví dụ thắng cuộc bên dưới là Global Canvas 2026 (The Book of Life) — học cách kể một ý mạnh, không chép lại bài năm trước.",
      en: "Winning examples below are from Global Canvas 2026 (The Book of Life) — study strong storytelling, don’t copy last year’s work.",
    },
    theory: [
      {
        vi: "Đọc đề Global Canvas 2027: Ecosystem Engineers — Build. Shape. Thrive. (Những kỹ sư sinh thái — Xây dựng. Định hình. Phát triển.)",
        en: "Read the Global Canvas 2027 brief: Ecosystem Engineers — Build. Shape. Thrive.",
      },
      {
        vi: "Đề tài: Kỹ sư sinh thái xây dựng và định hình môi trường sống: Loài sinh vật hoạt động, tạo không gian sinh sống cho các loại động vật và thực vật khác, giữ đất, nước và chất dinh dưỡng. Ví dụ: Hải ly đắp đập trên sông suối để tạo ra các vùng đất ngập nước (đầm lầy), giun đất đào hang và tiêu hóa chất hữu cơ làm đất tơi xốp, giúp đất giữ nước và không khí tốt hơn.",
        en: "Theme: Ecosystem engineers build and shape habitats—organisms whose activity creates living space for other animals and plants while holding soil, water, and nutrients. Examples: beavers building dams on rivers and streams to create wetlands (marshes), and earthworms burrowing and breaking down organic matter to loosen soil so it holds water and air better.",
      },
      {
        vi: "Học viên cần phát triển vài hướng ý tưởng về một loài có hoạt động xây dựng môi trường sống như ví dụ trên, rồi chọn một ý tưởng hợp lý nhất. Không chỉ vẽ hình loài vật đẹp, mà còn nhấn mạnh hành động xây dựng môi trường.",
        en: "Students should develop several idea directions around a species that actively builds or shapes its habitat like the examples above, then choose the strongest one. Don't just draw a pretty animal—highlight the action of building the habitat.",
      },
      {
        vi: "Cuộc thi dành cho học viên 6–16 tuổi (tính đến ngày 16/2/2027).",
        en: "The contest is for students aged 6–16 (age on 16 Feb 2027).",
      },
    ],
    examples: {
      vi: "Một loài, nhiều việc tại một thời điểm: Bầy hải ly xây đập (kéo cành, chặn nước, xây đập...) hoặc voi hoạt động thay đổi môi trường rừng (húc đổ cây lớn tạo khoảng trống cho cây tầng thấp, phân voi phát tán hạt giống, vết chân tạo vũng nước nhỏ cho các loài lưỡng cư và côn trùng...). Thêm khung cảnh môi trường xung quanh. Chú ý ưu tiên giữ điểm nhấn ở các hoạt động chính, không đưa thêm chi tiết vào cảnh nền.",
      en: "One species, multiple actions at the same moment: a group of beavers building a dam (hauling branches, blocking water, stacking the dam...) or elephants reshaping the forest (pushing down large trees to open light for understory plants, spreading seeds in dung, leaving footprints that form small puddles for amphibians and insects...). Add the surrounding habitat, keeping the focus on the main actions without adding extra details to the background.",
    },
    exercise: {
      vi: "Trả lời quiz và điền mô tả. Buổi 1 nộp quiz và mô tả — không cần nộp ảnh tranh. Đây là lựa chọn kế hoạch vẽ, không có đáp án đúng hoặc sai.",
      en: "Answer the quiz and write the descriptions. Session 1 submits quiz + description — no artwork upload. (Planning choices — no right or wrong answers.)",
    },
    difficulty: {
      vi: "Chọn một loài động vật cụ thể, tìm các hành động đặc trưng rõ ràng. Các hành động này nên thể hiện việc tương tác với môi trường xung quanh.",
      en: "Choose one specific animal species and identify clear, distinctive actions that show how it interacts with its surrounding environment.",
    },
    artworks: [],
  },
  {
    id: "session-2",
    number: 2,
    slug: "subject-study",
    title: {
      vi: "Xác định chủ thể và nội dung bài vẽ",
      en: "Define subject and story content",
    },
    subtitle: {
      vi: "Nghiên cứu loài động vật \"kỹ sư sinh thái\" trước khi đi vào bố cục",
      en: "Study your \"ecosystem engineer\" animal before moving into composition",
    },
    homeLabel: {
      vi: "Phác thảo ghi chép tư liệu",
      en: "Reference sketches and study notes",
    },
    wildPhases: ["create"],
    note: {
      vi: "Chủ thể là loài động vật \"kỹ sư sinh thái\". Nội dung là hành động xây, sửa hoặc giữ môi trường.",
      en: "Subject = an \"ecosystem engineer\" animal. Content = the building / shaping / sustaining action.",
    },
    theory: [
      {
        vi: "Xác định loài động vật chủ thể và nội dung đã chọn ở buổi 1:\nTìm hiểu các đặc điểm chính của loài động vật này: Kích thước, màu sắc, tỉ lệ đầu, thân... cùng các đặc điểm đặc biệt (sừng, đuôi, răng...).",
        en: "Identify the animal subject and content chosen in Session 1:\nLearn the main features of this animal: size, color, head and body proportions... plus distinctive traits (horns, tail, teeth...).",
      },
      {
        vi: "Tìm tư liệu tham khảo các hoạt động của loài này: Cách chúng ăn uống, sinh hoạt, tương tác với môi trường xung quanh.",
        en: "Gather references of this animal's activities: how it eats, moves, lives, and interacts with its surrounding environment.",
      },
      {
        vi: "Các tranh đoạt giải trước đây đều thể hiện được chủ thể nổi bật và các hoạt động rõ ràng. Đó là mục tiêu nghiên cứu buổi này.",
        en: "Past winning artworks all show a standout subject and clear actions. That is the study goal for this session.",
      },
    ],
    examples: {
      vi: "Vẽ vài tư thế: đứng, ngồi hoặc nằm, đang nghỉ, và đang làm việc. Thêm góc nghiêng, nhìn từ phía sau và lúc đang chuyển động. Tập phân tích hình dựa trên đường bao lớn để chuẩn bị cho việc ghép vào bố cục.",
      en: "Draw several poses: standing, sitting or lying, resting, and working. Add a side view, a view from behind, and mid-motion. Practise analysing shapes from the big outline to prepare for placing them into the composition.",
    },
    exercise: {
      vi: "Vẽ nhiều phác thảo nhỏ của cùng một loại, với tư thế và góc nhìn khác nhau trên cùng 1 trang giấy. Bạn chưa cần tô màu hoặc xếp bố cục hoàn chỉnh",
      en: "Draw many small sketches of the same kind, in different poses and from different viewpoints, on the same sheet of paper. You do not need to add color or arrange a complete composition yet.",
    },
    demoVideo: beaverDemoVideo,
    difficulty: {
      vi: "Ít nhất ba tư thế nhận diện rõ ràng, vẽ đường bao và hình khối lớn trước (đừng đưa chi tiết vào ở bước này). Chủ thể, nội dung và môi trường gắn với ý buổi 1.",
      en: "At least three clearly recognisable poses; draw the outline and big shapes first (don't add details at this step). Subject, content, and environment stay tied to the Session 1 idea.",
    },
    artworks: session2SampleArtworks,
  },
  {
    id: "session-3",
    number: 3,
    slug: "line-composition",
    title: {
      vi: "Bố cục, bản nét, vẽ đen trắng",
      en: "Composition, line, black & white",
    },
    subtitle: {
      vi: "Đưa nghiên cứu vào tờ bài chính — chưa lên màu",
      en: "Bring studies onto the final page — no color yet",
    },
    homeLabel: {
      vi: "Làm bài phác thảo bố cục",
      en: "Create a composition sketch",
    },
    wildPhases: ["create"],
    theory: [
      {
        vi: "Đưa hình nghiên cứu buổi 2 vào bố cục trên tờ bài chính. Vẫn một ý tưởng dự thi.",
        en: "Move session 2 studies into a composition on the final page. Still one Ecosystem Engineers idea.",
      },
      {
        vi: "Chọn chỗ đặt loài và chỗ đặt công trình hoặc môi trường đang đổi. Thử hai phương án nhanh rồi chọn một.",
        en: "Place the species and the structure / changing habitat. Try two quick layouts, then commit to one.",
      },
      {
        vi: "Hoàn thiện bản nét đen trắng đủ rõ để buổi 4 chỉ việc lên màu cơ bản.",
        en: "Finish a black-and-white line drawing clear enough that session 4 is only base color.",
      },
    ],
    examples: {
      vi: "Loài lớn, dễ thấy, gần giữa trang, cùng chia trang với công trình hoặc môi trường. Bản nét sạch, ít vật phụ, đọc được từ xa. Chừa khoảng trống phía hướng loài đang làm việc, và hoàn thiện nét trước khi lên màu.",
      en: "A large, clear species near the center, sharing the page with the structure or habitat. Clean line, few extras, readable from afar. Leave breathing space in the direction of the action, and finish the line before color.",
    },
    exercise: {
      vi: "Thử hai phương án bố cục, chọn một, hoàn thiện bản nét đen trắng cho ý tưởng dự thi.",
      en: "Try two layouts, pick one, finish the black-and-white line drawing for the Ecosystem Engineers idea.",
    },
    demoVideo: session3DemoVideo,
    difficulty: {
      vi: "Một hình chính, bản nét rõ, ít vật phụ. Hai khối — loài và chỗ nó đang đổi — chỉ đen trắng. Có khoảng trống và hướng nhìn. Bản nét đủ cho buổi 4.",
      en: "One main form, clear line, few extras. Two masses — the species and the place it changes — in black and white only. Breathing space and an eye path; the line is ready for session 4.",
    },
    artworks: session3SampleArtworks,
  },
  {
    id: "session-4",
    number: 4,
    slug: "base-color",
    title: {
      vi: "Lên màu cơ bản",
      en: "Base color",
    },
    subtitle: {
      vi: "Tô màu tổng thể - chưa vẽ chi tiết",
      en: "Overall color first — no detail yet",
    },
    homeLabel: {
      vi: "Làm bài phác thảo màu",
      en: "Create a color study",
    },
    wildPhases: ["reflect"],
    theory: [
      {
        vi: "Lên màu cơ bản trên bản nét buổi 3. Phân màu lớn: loài / công trình / nền. Quan hệ sáng–tối tổng thể trước.",
        en: "Lay base color on session 3’s line. Big color areas: species / structure / ground. Overall light–dark first.",
      },
      {
        vi: "Chưa chi tiết mắt, lông, vảy hay họa tiết nhỏ. Thể lệ nhận nhiều chất liệu; collage và vật liệu tái chế được khuyến khích.",
        en: "No eye, fur, scale, or pattern detail yet. Contest allows many media; collage and recycled materials are encouraged.",
      },
    ],
    examples: {
      vi: "Hai hoặc ba màu lớn: một cho loài, một cho môi trường hoặc công trình, khác màu đất, nước hoặc gỗ. Tô đều vùng lớn và khối sáng–tối trước. Chưa vẽ mắt, lông hay họa tiết nhỏ.",
      en: "Two or three big colors: one for the species, one for the habitat or structure, different from earth, water, or wood. Fill the large areas evenly and set the light–dark masses first. No eyes, fur, or tiny patterns yet.",
    },
    exercise: {
      vi: "Lên màu cơ bản cho bài vẽ dự thi. Chỉ tổng thể, chưa chi tiết.",
      en: "Apply base color to the Ecosystem Engineers final piece. Overall only, no detail.",
    },
    demoVideo: session4DemoVideo,
    difficulty: {
      vi: "Ít màu, hình vẫn rõ từ xa. Phân được màu loài và màu chỗ nó sửa. Có quan hệ sáng–tối tổng thể; nền không tranh với ý chính.",
      en: "Few colors, and the shapes still read from afar. Species color is distinct from the place it is shaping. An overall light–dark relationship; the background does not fight the idea.",
    },
    artworks: session4SampleArtworks,
  },
  {
    id: "session-5",
    number: 5,
    slug: "detail-color",
    title: {
      vi: "Lên màu chi tiết",
      en: "Detail color",
    },
    subtitle: {
      vi: "Chi tiết phục vụ ý — không trang trí kín trang",
      en: "Detail serves the idea — don’t decorate the whole page",
    },
    homeLabel: {
      vi: "Làm bài màu chi tiết",
      en: "Develop the detailed color painting",
    },
    wildPhases: ["reflect"],
    theory: [
      {
        vi: "Lên màu chi tiết trên tổng thể buổi 4. Ưu tiên chỗ tiếp xúc giữa loài và môi trường / công trình.",
        en: "Add detail color on session 4’s base. Prioritize contact between species and habitat / structure.",
      },
      {
        vi: "Giữ khối lớn. Nếu chi tiết làm mất ý “đang xây / sửa”, bỏ hoặc giảm.",
        en: "Keep big masses. If detail kills the “building / shaping” idea, cut it back.",
      },
    ],
    examples: {
      vi: "Siết mắt, chỗ đang làm việc, và chỗ loài chạm môi trường. Thêm một ít chất bề mặt của da, lông hoặc vảy, và của đất, gỗ hoặc nước. Chi tiết phục vụ ý, không phủ kín trang.",
      en: "Tighten the eyes, the working spot, and where the species meets its habitat. Add a little surface quality to skin, fur, or scales, and to earth, wood, or water. Detail serves the idea and does not fill the page.",
    },
    exercise: {
      vi: "Lên màu chi tiết trên bài đã có màu cơ bản. Giữ ý tưởng dự thi đọc được từ xa.",
      en: "Add detail color on the base-colored piece. Keep the Ecosystem Engineers idea readable from afar.",
    },
    difficulty: {
      vi: "Một điểm chi tiết chính, vẫn giữ màu lớn buổi 4. Có chất bề mặt ở loài và ở môi trường. Chi tiết nằm ở chỗ tiếp xúc và đường nhìn chính.",
      en: "One main detail focus, while keeping session 4’s big colors. Surface quality on both the species and the habitat. Detail sits at the contact points and along the main gaze path.",
    },
    artworks: [
      {
        url: artworkUrl("2026/04/1st-place-1728.Dylan-Zhang.jpeg"),
        alt: {
          vi: "Who Will Save the Humans? — chi tiết phục vụ ý",
          en: "Who Will Save the Humans? — detail serving the idea",
        },
        credit: "Dylan Zhang · Global Canvas 2026 · 1st, 8–11 Individual",
        ageGroup: "8–11",
        note: {
          vi: "Chi tiết nằm trong cấu trúc lớn, không phá bố cục.",
          en: "Detail lives inside a large structure, not against the composition.",
        },
      },
      {
        url: artworkUrl("2026/04/3rd-place-1988.-Run-Xiong.jpg"),
        alt: {
          vi: "One Rip at a Time của Run Xiong",
          en: "One Rip at a Time by Run Xiong",
        },
        credit: "Run Xiong · Global Canvas 2026 · 3rd, 12–16 Individual",
        ageGroup: "12–16",
        note: {
          vi: "Siết một–hai điểm chính thay vì phủ kín.",
          en: "Tighten one or two accents instead of covering everything.",
        },
      },
    ],
  },
  {
    id: "session-6",
    number: 6,
    slug: "critique-submit",
    title: {
      vi: "Hoàn thiện",
      en: "Finalize",
    },
    subtitle: {
      vi: "Buổi ngắn — không mở ý mới",
      en: "Short session — no new ideas",
    },
    homeLabel: {
      vi: "Chỉnh sửa và gửi tranh.",
      en: "Revise and submit your artwork.",
    },
    wildPhases: ["submit"],
    note: {
      vi: "Hoàn thiện bài → giáo viên chấm và góp ý → sửa và duyệt cuối → phụ huynh nộp form cá nhân (hạn 23:59 16/2/2027 giờ Anh / 06:59 17/2/2027 giờ VN).",
      en: "Finish the piece → teacher grades and gives notes → revise and final approve → parent submits the individual form (deadline 23:59 16 Feb 2027 UK / 06:59 17 Feb 2027 VN).",
    },
    theory: [
      {
        vi: "Buổi ngắn: không mở ý mới. Giữ một bài vẽ dự thi hoàn thiện.",
        en: "Short session: no new concept. Keep one finished Ecosystem Engineers artwork.",
      },
      {
        vi: "Học sinh không tự kiểm / tự chấm. Giáo viên xem bài, chấm theo thang riêng và góp ý sửa.",
        en: "Learners do not self-check or self-score. The teacher reviews, grades on the teacher scale, and gives revision notes.",
      },
      {
        vi: "Sau khi giáo viên duyệt bài cuối và chụp/scan: điền Giới thiệu tác giả / Giới thiệu tác phẩm; phụ huynh nộp form cá nhân.",
        en: "After final teacher approval and photo/scan: fill About the Artist / About the Artwork; a parent submits the individual form.",
      },
      {
        vi: "Ảnh/scan rõ; không ảnh trẻ cầm tranh; không AI; không gửi bản cứng. Hạn chính thức: 23:59 16/2/2027 giờ Anh (= 06:59 17/2/2027 giờ VN); nên nộp sớm hơn khoảng 1 tuần.",
        en: "Clear photo/scan; no child-holding-art photo; no AI; no physical mail. Official deadline: 23:59 16 Feb 2027 UK (= 06:59 17 Feb 2027 VN); aim to submit about a week earlier.",
      },
      {
        vi: "Chỉ dùng form cá nhân DSWF: https://davidshepherd.org/individual-entry/",
        en: "This class uses the DSWF individual form only: https://davidshepherd.org/individual-entry/",
      },
    ],
    examples: {
      vi: "Sửa một hai chỗ giáo viên góp ý, rồi khép bài sau khi được duyệt cuối. Ảnh nộp rõ, đủ sáng. Phụ huynh giữ form cá nhân, kèm họ tên, tuổi tại 16/2/2027, quốc tịch, và phần Giới thiệu tác giả / Giới thiệu tác phẩm.",
      en: "Fix the one or two spots the teacher noted, then close the piece after final approval. The photo should be clear and bright. A parent keeps the individual form ready, with name, age on 16 Feb 2027, nationality, and About the Artist / About the Artwork.",
    },
    exercise: {
      vi: "Hoàn thiện bài → chờ giáo viên góp ý → sửa theo góp ý → duyệt cuối + chụp/scan → phụ huynh nộp form cá nhân.",
      en: "Finish the piece → wait for teacher feedback → revise → final approval + photo/scan → parent submits the individual form.",
    },
    difficulty: {
      vi: "Sửa đúng chỗ được góp ý và ảnh rõ. Chỉnh sửa xong, đủ thông tin học viên. File và hồ sơ sẵn sàng gửi trước hạn.",
      en: "Fix the noted spots and keep the photo clear. Revisions are done and the learner’s details are complete. File and paperwork are ready before the deadline.",
    },
    artworks: [],
  },
];

export function getSession(id: string): SessionContent | undefined {
  return sessions.find((s) => s.id === id || s.slug === id || `session-${s.number}` === id);
}

/** Studio sessions 1–6 (excludes Intro) */
export const studioSessions = sessions.filter((s) => !s.isIntro);

export const maxSessionNumber = Math.max(...sessions.map((s) => s.number));

export function sessionListLabel(
  session: SessionContent,
  t: (copy: LocalizedString) => string,
): string {
  if (session.isIntro) return t(uiCopy.intro);
  return `${t(uiCopy.sessionWord)} ${session.number}`;
}

export function t(copy: LocalizedString, locale: "vi" | "en"): string {
  return copy[locale];
}
