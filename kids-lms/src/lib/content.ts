import type { ArtworkExample, LocalizedString, SessionContent } from "./types";
import { artworkUrl, beaverDemoVideo, introVideoUrl, session2SampleUrls } from "./media";

export const courseMeta = {
  id: "global-canvas-2027",
  slug: "global-canvas",
  title: {
    vi: "Global Canvas 2027",
    en: "Global Canvas 2027",
  } satisfies LocalizedString,
  theme: {
    vi: "Ecosystem Engineers",
    en: "Ecosystem Engineers",
  } satisfies LocalizedString,
  tagline: {
    vi: "Build. Shape. Thrive. — loài kỹ sư hệ sinh thái",
    en: "Build. Shape. Thrive. — ecosystem engineer species",
  } satisfies LocalizedString,
  organizer: {
    vi: "David Shepherd Wildlife Foundation (Anh)",
    en: "David Shepherd Wildlife Foundation (UK)",
  } satisfies LocalizedString,
  deadline: {
    vi: "Hạn nộp 16/2/2027, 23:59 giờ Anh",
    en: "Deadline 16 Feb 2027, 23:59 UK time",
  } satisfies LocalizedString,
  ages: {
    vi: "Nhóm thi 4–7 · 8–11 · 12–16 (tính tuổi tại 16/2/2027)",
    en: "Contest ages 4–7 · 8–11 · 12–16 (age on 16 Feb 2027)",
  } satisfies LocalizedString,
  summary: {
    vi: "Bắt đầu bằng Intro (cách dùng khóa), rồi sáu buổi cho một ý: loài “kỹ sư hệ sinh thái”. Mỗi buổi: lý thuyết → ví dụ → bài tập → nộp → giáo viên đánh giá. Pass mới mở buổi tiếp.",
    en: "Start with Intro (how the course works), then six sessions on one idea: an ecosystem engineer. Each session: theory → examples → exercise → submit → teacher review. Pass unlocks the next session.",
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
  wildAtArtNote: {
    vi: "Cảm hứng Wild At Art: Research → Create → Reflect → Submit — gắn nhẹ vào từng buổi.",
    en: "Wild At Art cue: Research → Create → Reflect → Submit — lightly mapped into each session.",
  } satisfies LocalizedString,
};

export const uiCopy = {
  brand: { vi: "Art Tutor Hanoi", en: "Art Tutor Hanoi" },
  courseHome: { vi: "Trang khóa học", en: "Course home" },
  sessions: { vi: "Buổi học", en: "Sessions" },
  /** Singular label for sidebar / session chrome: "Session 1", not "Sessions 1". */
  sessionWord: { vi: "Buổi", en: "Session" },
  progress: { vi: "Tiến độ", en: "Progress" },
  of: { vi: "trên", en: "of" },
  unlocked: { vi: "đã mở", en: "unlocked" },
  locked: { vi: "Khóa — cần Pass buổi trước", en: "Locked — pass the previous session" },
  continue: { vi: "Tiếp tục học", en: "Continue learning" },
  start: { vi: "Bắt đầu Intro", en: "Start Intro" },
  intro: { vi: "Intro", en: "Intro" },
  introLabel: { vi: "Hướng dẫn dùng", en: "How to use" },
  introVideo: { vi: "Video hướng dẫn", en: "Intro video" },
  theory: { vi: "Lý thuyết", en: "Theory" },
  examples: { vi: "Ví dụ theo nhóm tuổi", en: "Examples by age group" },
  artworks: { vi: "Tranh mẫu", en: "Sample artwork" },
  exercise: { vi: "Bài tập", en: "Exercise" },
  difficulty: { vi: "Độ khó", en: "Difficulty" },
  upload: { vi: "Nộp bài", en: "Submit artwork" },
  uploadHint: {
    vi: "Chụp hoặc scan bài của buổi này (JPG/PNG). Tiến độ lưu trên trình duyệt của bạn.",
    en: "Photo or scan this session’s work (JPG/PNG). Progress is saved in your browser.",
  },
  /** Session 1 text submit (quiz + description; no artwork upload). */
  session1Submit: { vi: "Nộp bài", en: "Submit" },
  session1SubmitHint: {
    vi: "Buổi 1 không cần upload tranh. Hoàn thành quiz và phần mô tả ở trên, rồi bấm nộp. Bài nộp là câu trả lời quiz + mô tả.",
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
  /** Session 2 thread: idea text posted with each artwork update. */
  session2IdeaLabel: {
    vi: "Mô tả ý tưởng của em",
    en: "Describe your idea",
  },
  session2IdeaPlaceholder: {
    vi: "Ví dụ: Con hải ly đang xây đập trên dòng sông, giúp cả khu rừng có thêm nước.",
    en: "Example: A beaver building a dam on the river so the whole forest gets more water.",
  },
  session2Update: { vi: "Cập nhật", en: "Update" },
  session2NeedImage: {
    vi: "Hãy chọn ảnh bài vẽ trước khi cập nhật.",
    en: "Choose your artwork image before updating.",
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
    vi: "Không lưu được vì bộ nhớ trình duyệt đã đầy. Hãy chọn ảnh nhỏ hơn.",
    en: "Couldn't save because browser storage is full. Choose a smaller image.",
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
    vi: "Chưa lưu được lên máy chủ. Hãy thử lại.",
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
  threadAdded: { vi: "Đã thêm học sinh.", en: "Student added." },
  threadUsernameTaken: {
    vi: "Tên đăng nhập này đã có.",
    en: "That username is already used.",
  },
  threadUsernameInvalid: {
    vi: "Tên đăng nhập cần 2–40 ký tự: chữ, số, dấu chấm, gạch dưới hoặc gạch ngang.",
    en: "Username must be 2–40 characters: letters, numbers, dot, underscore, or hyphen.",
  },
  threadPasswordMissing: { vi: "Hãy nhập mật khẩu.", en: "Enter a password." },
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
  resetDemo: { vi: "Reset demo", en: "Reset demo" },
  nextSession: { vi: "Buổi tiếp theo", en: "Next session" },
  prevSession: { vi: "Buổi trước", en: "Previous session" },
  checklist: { vi: "Checklist nộp thi", en: "Contest checklist" },
  wildCue: { vi: "Wild At Art", en: "Wild At Art" },
  sampleData: {
    vi: "Global Canvas 2027 · Ecosystem Engineers",
    en: "Global Canvas 2027 · Ecosystem Engineers",
  },
  sessionNote: { vi: "Ghi chú buổi", en: "Session note" },
  credit: { vi: "Nguồn", en: "Credit" },
  factsTitle: { vi: "Facts kỳ thi", en: "Contest facts" },
  openContest: { vi: "Trang ban tổ chức", en: "Organizer page" },
  openForm: { vi: "Form cá nhân", en: "Individual form" },
  ageBands: {
    // Studio curriculum keys map to Global Canvas contest age groups in the UI.
    "6-9": { vi: "4–7 tuổi", en: "4–7 years" },
    "10-14": { vi: "8–11 tuổi", en: "8–11 years" },
    "15-18": { vi: "12–16 tuổi", en: "12–16 years" },
  },
  phases: {
    research: { vi: "Research", en: "Research" },
    create: { vi: "Create", en: "Create" },
    reflect: { vi: "Reflect", en: "Reflect" },
    submit: { vi: "Submit", en: "Submit" },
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
    vi: "Mỗi buổi 20 phút · Đặt trước tối thiểu 24 giờ · Với bé 4–7 tuổi, phụ huynh nên ngồi nghe 5 phút cuối.",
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
    vi: "Chọn ngày và khung giờ phù hợp (đặt trước tối thiểu 24 giờ). Nhớ nộp ảnh bài mới nhất trên LMS trước giờ hẹn để giáo viên xem trước.",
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
  chatButton: { vi: "Chat với GV", en: "Chat with Teacher" },
  chatTitle: { vi: "Chat với GV", en: "Chat with Teacher" },
  chatClose: { vi: "Đóng", en: "Close" },
  chatSignInHint: {
    vi: "Đăng nhập bằng tài khoản học viên để nhắn với giáo viên.",
    en: "Sign in with your student account to message the teacher.",
  },
  chatPlaceholder: { vi: "Nhắn cho giáo viên…", en: "Message your teacher…" },
  chatSend: { vi: "Gửi", en: "Send" },
  chatEmpty: {
    vi: "Chưa có tin nhắn. Hãy gửi câu hỏi cho giáo viên.",
    en: "No messages yet. Send your teacher a question.",
  },
  chatWelcomeLabel: { vi: "Cô giáo", en: "Teacher" },
  chatWelcome: {
    vi: "Chào em! Em có thắc mắc gì về bài học hay bài vẽ thì nhắn cho cô ở đây nhé. Cô sẽ trả lời em trong khoảng 1–2 tiếng (trong giờ làm việc tại Việt Nam).",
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
  chatContextResources: { vi: "Tài nguyên", en: "Resources" },
  chatContextGallery: { vi: "Thư viện", en: "Gallery" },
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
    vi: "Học đủ sáu buổi trên khóa này.",
    en: "Complete all six sessions in this course.",
  },
  {
    vi: "Sau đánh giá buổi 6, chọn một bài hoàn thiện để gửi.",
    en: "After session 6 review, pick one finished piece to enter.",
  },
  {
    vi: "Chụp hoặc scan rõ, đủ sáng — không ảnh trẻ đang cầm tranh.",
    en: "Clear well-lit photo/scan — no photo of the child holding the artwork.",
  },
  {
    vi: "Không dùng AI tạo tranh; bài phải do trẻ làm, không gửi bản cứng.",
    en: "No AI-generated art; the child must make the work; no physical mail-in.",
  },
  {
    vi: "Thu đủ thông tin: họ tên, tuổi (tại 16/2/2027), quốc tịch, tên bài, chất liệu…",
    en: "Gather name, age (on 16 Feb 2027), nationality, artwork title, medium…",
  },
  {
    vi: "Phụ huynh nộp form cá nhân DSWF trước 06:59 ngày 17/2/2027 (giờ Việt Nam).",
    en: "Parent submits the DSWF individual form before 06:59 on 17 Feb 2027 (Vietnam time).",
  },
  {
    vi: "Đọc và đồng ý Terms trên trang ban tổ chức trước khi gửi.",
    en: "Read and accept the organizer’s Terms before sending.",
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
    vi: "Bảng tuổi thi 4–7 / 8–11 / 12–16 tính tại ngày 16/2/2027.",
    en: "Contest age bands 4–7 / 8–11 / 12–16 are calculated on 16 Feb 2027.",
  },
  {
    vi: "Chỉ nộp ảnh/scan online — không gửi tranh bản cứng cho DSWF.",
    en: "Online photo/scan only — do not mail physical artwork to DSWF.",
  },
  {
    vi: "Đọc và đồng ý Terms & conditions trên trang Global Canvas trước khi gửi.",
    en: "Read and accept the Global Canvas Terms & conditions before entering.",
  },
];

export const introClassRules: LocalizedString[] = [
  {
    vi: "Không tô đè / phóng hình (tracing) làm bài nộp lớp hoặc thi.",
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
    title: { vi: "About the Artist", en: "About the Artist" },
    body: {
      vi: "Họ tên (như trên form), tuổi tại 16/2/2027, quốc tịch, lớp/studio. Một câu: vì sao chọn loài kỹ sư này.",
      en: "Name (as on the form), age on 16 Feb 2027, nationality, class/studio. One sentence: why this engineer species.",
    },
  },
  aboutArtwork: {
    title: { vi: "About the Artwork", en: "About the Artwork" },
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
  vi: "Giáo viên sẽ xem bài và góp ý cho em.",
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

export const sessions: SessionContent[] = [
  {
    id: "session-intro",
    number: 0,
    slug: "intro",
    isIntro: true,
    videoUrl: introVideoUrl,
    title: {
      vi: "Cách học trên khóa này",
      en: "How this course works",
    },
    subtitle: {
      vi: "Giống Coursera: xem bài → nộp → Pass/Fail → mở buổi tiếp",
      en: "Coursera-style: read → submit → Pass/Fail → unlock the next session",
    },
    wildPhases: [],
    note: {
      vi: "Intro không phải bài vẽ thi. Làm xong để quen nút bấm trước Buổi 1.",
      en: "Intro is not contest artwork. Finish it so the buttons feel familiar before Session 1.",
    },
    theory: [
      {
        vi: "Thanh bên trái liệt kê Intro rồi Buổi 1–6. Chấm màu: mở / chờ chấm / Đạt / Chưa đạt / khóa.",
        en: "The left sidebar lists Intro, then Sessions 1–6. Dot colors: open / pending / Pass / Fail / locked.",
      },
      {
        vi: "Mở một buổi để đọc lý thuyết, ví dụ theo nhóm tuổi thi (4–7 / 8–11 / 12–16), bài tập. Cuối trang có Nộp bài.",
        en: "Open a session to read theory, contest age-band examples (4–7 / 8–11 / 12–16), and the exercise. Submit sits at the bottom.",
      },
      {
        vi: "Học viên: chọn ảnh (JPG/PNG) → Nộp. Trạng thái Chờ chấm. Đổi sang Giáo viên trên thanh trên để chấm.",
        en: "Learner: choose an image (JPG/PNG) → Submit. Status becomes Pending. Switch to Teacher in the top bar to grade.",
      },
      {
        vi: "Giáo viên: Đạt hoặc Chưa đạt + nhận xét ngắn. Đạt mới mở buổi kế. Chưa đạt → sửa và nộp lại.",
        en: "Teacher: Pass or Fail plus a short comment. Pass unlocks the next session. Fail → revise and resubmit.",
      },
      {
        vi: "VI/EN đổi ngôn ngữ. Resource Hub và Gallery nằm dưới danh sách buổi.",
        en: "VI/EN switches language. Resource Hub and Gallery sit under the session list.",
      },
    ],
    examples: {
      "6-9": {
        vi: "Phụ huynh giúp mở Intro, nộp một ảnh bất kỳ để thử, rồi nhờ giáo viên bấm Đạt.",
        en: "A parent can open Intro, submit any practice photo, then ask the teacher to Pass.",
      },
      "10-14": {
        vi: "Tự mở sidebar, đọc hết Intro, nộp ảnh thử, đổi vai trò Giáo viên để tự Pass demo.",
        en: "Open the sidebar yourself, finish Intro, upload a practice image, switch to Teacher and Pass the demo.",
      },
      "15-18": {
        vi: "Làm đủ vòng: nộp → Fail thử → nộp lại → Pass → kiểm tra Buổi 1 đã mở.",
        en: "Run the full loop: submit → try Fail → resubmit → Pass → confirm Session 1 unlocked.",
      },
    },
    exercise: {
      vi: "Nộp một ảnh bất kỳ (có thể là ảnh bàn học) để thử nút Nộp. Đổi sang Giáo viên → Đạt để mở Buổi 1.",
      en: "Submit any image (even a desk photo) to try Submit. Switch to Teacher → Pass to unlock Session 1.",
    },
    difficulty: {
      "6-9": {
        vi: "Chỉ cần nộp được một ảnh và thấy trạng thái Chờ chấm.",
        en: "Just get one image submitted and see Pending.",
      },
      "10-14": {
        vi: "Hiểu Pass mở buổi sau; Fail phải nộp lại.",
        en: "Understand Pass unlocks the next session; Fail means resubmit.",
      },
      "15-18": {
        vi: "Tự chấm demo cả Pass và Fail trước khi vào Buổi 1.",
        en: "Self-grade both Pass and Fail in the demo before Session 1.",
      },
    },
    artworks: [],
  },
  {
    id: "session-1",
    number: 1,
    slug: "theme-research",
    title: {
      vi: "Nghiên cứu chủ đề, phát triển ý tưởng",
      en: "Theme research & idea development",
    },
    subtitle: {
      vi: "Chọn một ý Ecosystem Engineers đi suốt sáu buổi",
      en: "Pick one Ecosystem Engineers idea for all six sessions",
    },
    wildPhases: ["research"],
    note: {
      vi: "Ví dụ thắng cuộc bên dưới là Global Canvas 2026 (The Book of Life) — học cách kể một ý mạnh, không copy đề năm trước.",
      en: "Winning examples below are from Global Canvas 2026 (The Book of Life) — study strong storytelling, don’t copy last year’s theme.",
    },
    theory: [
      {
        vi: "Đọc đề Global Canvas 2027: Ecosystem Engineers — Build. Shape. Thrive.",
        en: "Read the Global Canvas 2027 brief: Ecosystem Engineers — Build. Shape. Thrive.",
      },
      {
        vi: "Ecosystem engineers là loài xây và định hình môi trường sống: tạo chỗ cho thực vật và động vật khác, giữ đất, nước và dinh dưỡng. Ví dụ: voi châu Phi đẩy cây; bọ phân; hải ly; mối; san hô…",
        en: "Ecosystem engineers build and shape habitats: creating space for other life, holding soil, water, and nutrients. Examples: African elephants pushing trees; dung beetles; beavers; termites; coral…",
      },
      {
        vi: "Phát triển vài hướng ý quanh một loài đang thay đổi chỗ ở. Chọn một ý. Không vẽ “động vật đẹp” mà quên hành động xây / sửa môi trường.",
        en: "Sketch a few directions around one species changing its place. Choose one idea. Don’t paint a “pretty animal” and forget the building / shaping action.",
      },
      {
        vi: "Chọn nhóm tuổi thi trên thanh trên: 4–7 / 8–11 / 12–16 (tính tại 16/2/2027). Trên 16 tuổi làm bài lớp nhưng không nộp kỳ này.",
        en: "Pick your contest age band in the top bar: 4–7 / 8–11 / 12–16 (age on 16 Feb 2027). Over 16 may do class work but cannot enter this year.",
      },
    ],
    examples: {
      "6-9": {
        vi: "Một loài dễ nhận đang làm một việc: hải ly kéo cành, voi đào hố nước, mối đắp tổ, san hô tạo rạn. Một ý, nền trống.",
        en: "One clear species doing one action: beaver dragging branches, elephant digging a water hole, termite building, coral forming a reef. One idea, empty background.",
      },
      "10-14": {
        vi: "Loài và chỗ nó đang đổi (đập, đường mòn, tổ, rạn). Thêm khối thân và khối công trình.",
        en: "Species plus the place it is changing (dam, trail, nest, reef). Add mass for the body and for the structure.",
      },
      "15-18": {
        vi: "Cùng một khoảnh khắc. Thêm hướng sáng và chỗ loài chạm đất, nước, gỗ hoặc đá.",
        en: "Same single moment. Add light direction and where the animal meets earth, water, wood, or stone.",
      },
    },
    exercise: {
      vi: "Trả lời quiz và điền mô tả. Buổi 1 nộp quiz + mô tả — không cần upload tranh. (Kế hoạch vẽ — không có đáp án đúng/sai.)",
      en: "Answer the quiz and write the descriptions. Session 1 submits quiz + description — no artwork upload. (Planning choices — no right or wrong answers.)",
    },
    difficulty: {
      "6-9": {
        vi: "Một hành động, hình rõ, không thêm loài thứ hai.",
        en: "One action, clear shapes, no second species.",
      },
      "10-14": {
        vi: "Có khối của loài và khối của việc nó đang làm.",
        en: "Mass for the animal and mass for what it is building.",
      },
      "15-18": {
        vi: "Phác đã gợi hướng sáng và chỗ tiếp xúc với môi trường.",
        en: "Thumbnails already suggest light and contact with the environment.",
      },
    },
    artworks: [
      {
        url: artworkUrl("2026/04/Josue-1st-place-4-7-individual.jpg"),
        alt: {
          vi: "My Book of All Creatures của Josue",
          en: "My Book of All Creatures by Josue",
        },
        credit: "Josue · Global Canvas 2026 · 1st, 4–7 Individual",
        ageGroup: "4–7",
        note: {
          vi: "Ý đề rõ từ xa. Với Ecosystem Engineers, một hành động xây môi trường cũng phải đọc được ngay.",
          en: "The idea reads from afar. For Ecosystem Engineers, the building action must read just as fast.",
        },
      },
      {
        url: artworkUrl("2026/04/1st-place-1728.Dylan-Zhang.jpeg"),
        alt: {
          vi: "Who Will Save the Humans? của Dylan Zhang",
          en: "Who Will Save the Humans? by Dylan Zhang",
        },
        credit: "Dylan Zhang · Global Canvas 2026 · 1st, 8–11 Individual",
        ageGroup: "8–11",
        note: {
          vi: "Một khoảnh khắc kể chuyện. Buổi 1: chọn một khoảnh khắc loài kỹ sư đang làm việc.",
          en: "One storytelling moment. Session 1: pick one moment of the engineer at work.",
        },
      },
      {
        url: artworkUrl("2026/04/1st-place-1728.Dylan-Zhang.jpeg"),
        alt: {
          vi: "Who Will Save the Humans? — Dylan Zhang (chi tiết ý)",
          en: "Who Will Save the Humans? — Dylan Zhang (idea detail)",
        },
        credit: "Dylan Zhang · Global Canvas 2026 · 1st, 8–11 Individual",
        ageGroup: "8–11",
        note: {
          vi: "Loài gắn với hệ quả môi trường. Ecosystem Engineers cần loài + chỗ nó đang đổi.",
          en: "Species tied to an environmental outcome. Ecosystem Engineers need species + the place being changed.",
        },
      },
    ],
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
      vi: "Nghiên cứu hình loài kỹ sư trước khi vào bố cục",
      en: "Study the engineer’s form before composition",
    },
    wildPhases: ["research"],
    note: {
      vi: "Chủ thể = loài kỹ sư. Nội dung = hành động xây / sửa / giữ môi trường.",
      en: "Subject = engineer species. Content = the building / shaping / sustaining action.",
    },
    theory: [
      {
        vi: "Xác định chủ thể và nội dung đã chọn ở buổi 1. Làm rõ hình để vẽ được: tỷ lệ thân, tư thế đang làm việc, vật liệu nó dùng.",
        en: "Lock the subject and content from session 1. Clarify form you can draw: body proportions, working pose, materials it uses.",
      },
      {
        vi: "Chưa xếp trang bài chính. Chưa tô màu. Tự tìm ảnh tham chiếu đúng loài đã chọn ở buổi 1: loài đang làm việc, tương tác với cây cối hoặc môi trường của nó.",
        en: "No final page layout yet. No color. Search reference photos of the species you chose in session 1: the animal at work, interacting with trees or its environment.",
      },
      {
        vi: "Tranh thắng cuộc cho thấy chủ thể rõ và hành động đọc được — đó là mục tiêu nghiên cứu buổi này.",
        en: "Winning works show a clear subject and readable action — that is this session’s research goal.",
      },
    ],
    examples: {
      "6-9": {
        vi: "Chọn rõ chủ thể và nội dung. Vẽ 2–3 tư thế: đứng, ngồi/nằm, đang làm việc.",
        en: "Name subject and content clearly. Draw 2–3 poses: standing, sitting/lying, working.",
      },
      "10-14": {
        vi: "Chủ thể và nội dung trên cùng tờ. Thêm góc: nghiêng, từ phía sau, hoặc khi đang chuyển động.",
        en: "Subject and content on one study sheet. Add angles: tilted, from behind, or mid-motion.",
      },
      "15-18": {
        vi: "Có tư thế nghỉ, tư thế làm việc, và khối cấu trúc trước khi vào bố cục.",
        en: "Resting pose, working pose, and structural masses before composition.",
      },
    },
    exercise: {
      vi: "Một tờ nghiên cứu: nhiều phác nhỏ cùng loài, khác tư thế hoặc góc. Chưa màu, chưa xếp trang bài chính.",
      en: "One study sheet: many small sketches of the same species in different poses or angles. No color, no final layout.",
    },
    demoVideo: beaverDemoVideo,
    difficulty: {
      "6-9": {
        vi: "Ít nhất hai tư thế đọc được từ xa.",
        en: "At least two poses readable from afar.",
      },
      "10-14": {
        vi: "Ít nhất ba biến thể; khối lớn đúng trước chi tiết.",
        en: "At least three variants; big masses before detail.",
      },
      "15-18": {
        vi: "Chủ thể, nội dung và môi trường gắn với ý buổi 1; chưa vẽ lông, vảy.",
        en: "Subject, content, and environment tied to session 1; no fur or scales yet.",
      },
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
    wildPhases: ["create"],
    theory: [
      {
        vi: "Đưa hình nghiên cứu buổi 2 vào bố cục trên tờ bài chính. Vẫn một ý Ecosystem Engineers.",
        en: "Move session 2 studies into a composition on the final page. Still one Ecosystem Engineers idea.",
      },
      {
        vi: "Chọn chỗ đặt loài và chỗ đặt công trình / môi trường đang đổi. Thử hai phương án nhanh rồi chọn một.",
        en: "Place the species and the structure / changing habitat. Try two quick layouts, then commit to one.",
      },
      {
        vi: "Hoàn thiện bản nét đen trắng đủ rõ để buổi 4 chỉ việc lên màu cơ bản.",
        en: "Finish a black-and-white line drawing clear enough that session 4 is only base color.",
      },
    ],
    examples: {
      "6-9": {
        vi: "Loài lớn, dễ thấy, gần giữa trang; bản nét sạch, ít vật phụ.",
        en: "Large, clear species near page center; clean line, few extras.",
      },
      "10-14": {
        vi: "Loài và công trình / môi trường chia trang. Bản nét đọc được từ xa.",
        en: "Species and structure / habitat share the page. Line reads from afar.",
      },
      "15-18": {
        vi: "Chừa khoảng trống phía hướng loài đang làm việc. Hoàn thiện bản nét trước khi lên màu.",
        en: "Leave breathing space in the direction of the action. Finish line before color.",
      },
    },
    exercise: {
      vi: "Thử hai phương án bố cục, chọn một, hoàn thiện bản nét đen trắng cho ý Ecosystem Engineers.",
      en: "Try two layouts, pick one, finish the black-and-white line drawing for the Ecosystem Engineers idea.",
    },
    difficulty: {
      "6-9": {
        vi: "Một hình chính, bản nét rõ, ít vật phụ.",
        en: "One main form, clear line, few extras.",
      },
      "10-14": {
        vi: "Hai khối: loài và chỗ nó đang đổi. Chỉ đen trắng.",
        en: "Two masses: species and the place it changes. Black and white only.",
      },
      "15-18": {
        vi: "Có khoảng trống và hướng nhìn. Bản nét đủ cho buổi 4.",
        en: "Breathing space and eye path. Line ready for session 4.",
      },
    },
    artworks: [
      {
        url: artworkUrl("2026/04/1st-place-2428.Carson-Xu.jpeg"),
        alt: {
          vi: "Tác phẩm Carson Xu — khối lớn",
          en: "Artwork by Carson Xu — big masses",
        },
        credit: "Carson Xu · Global Canvas 2026 · 1st, 12–16 Individual",
        ageGroup: "12–16",
        note: {
          vi: "Hai khối lớn chia trang, khoảng trống có chủ đích.",
          en: "Two big masses divide the page; empty space is intentional.",
        },
      },
      {
        url: artworkUrl("2026/05/Caroline-12-17-2nd-place-520.jpg"),
        alt: {
          vi: "Wild Jungle Life in My Dream của Caroline",
          en: "Wild Jungle Life in My Dream by Caroline",
        },
        credit: "Caroline · Global Canvas 2026 · 2nd, 12–16 Individual",
        ageGroup: "12–16",
        note: {
          vi: "Hướng nhìn và mật độ chi tiết có tầng bậc — giữ tầng bậc đó trên bản nét.",
          en: "Eye path and detail density are layered — keep that layering in the line drawing.",
        },
      },
    ],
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
      vi: "Tổng thể từ từ — chưa chi tiết",
      en: "Overall color first — no detail yet",
    },
    wildPhases: ["create"],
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
      "6-9": {
        vi: "Hai hoặc ba màu lớn. Một màu cho loài, một màu cho môi trường hoặc công trình.",
        en: "Two or three big colors. One for the species, one for habitat or structure.",
      },
      "10-14": {
        vi: "Màu thân khác màu đất, nước hoặc gỗ. Tô đều vùng lớn trước.",
        en: "Body color differs from earth, water, or wood. Fill large areas evenly first.",
      },
      "15-18": {
        vi: "Khối sáng–tối lớn trước. Chưa vẽ mắt, lông hay họa tiết nhỏ.",
        en: "Large light–dark masses first. No eyes, fur, or tiny patterns yet.",
      },
    },
    exercise: {
      vi: "Lên màu cơ bản cho bài chính Ecosystem Engineers. Chỉ tổng thể, chưa chi tiết.",
      en: "Apply base color to the Ecosystem Engineers final piece. Overall only, no detail.",
    },
    difficulty: {
      "6-9": {
        vi: "Ít màu, hình vẫn rõ từ xa.",
        en: "Few colors; shapes still read from afar.",
      },
      "10-14": {
        vi: "Phân được màu loài và màu chỗ nó sửa.",
        en: "Species color vs. the place it is shaping.",
      },
      "15-18": {
        vi: "Có quan hệ sáng–tối tổng thể. Nền không tranh với ý chính.",
        en: "Overall light–dark relationship. Background does not fight the idea.",
      },
    },
    artworks: [
      {
        url: artworkUrl("2026/04/Josue-1st-place-4-7-individual.jpg"),
        alt: {
          vi: "My Book of All Creatures — Josue",
          en: "My Book of All Creatures — Josue",
        },
        credit: "Josue · Global Canvas 2026 · 1st, 4–7 Individual",
        ageGroup: "4–7",
        note: {
          vi: "Màu lớn rõ, ít vùng tranh nhau. Giữ 2–4 vùng màu chính.",
          en: "Clear big colors, little conflict. Keep 2–4 main color areas.",
        },
      },
      {
        url: artworkUrl("2026/04/1st-place-2428.Carson-Xu.jpeg"),
        alt: {
          vi: "Tác phẩm Carson Xu",
          en: "Artwork by Carson Xu",
        },
        credit: "Carson Xu · Global Canvas 2026 · 1st, 12–16 Individual",
        ageGroup: "12–16",
        note: {
          vi: "Sáng–tối dẫn mắt trước khi thấy chi tiết. Đừng nhảy sang buổi 5 sớm.",
          en: "Light–dark leads the eye before detail. Don’t jump to session 5 early.",
        },
      },
    ],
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
    wildPhases: ["create"],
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
      "6-9": {
        vi: "Siết mắt và chỗ đang làm việc. Ít lông, ít vảy, ít họa tiết.",
        en: "Tighten eyes and the working spot. Little fur, scales, or pattern.",
      },
      "10-14": {
        vi: "Thêm chất bề mặt của da, lông hoặc vảy, và của đất, gỗ hoặc nước.",
        en: "Add surface quality of skin, fur, or scales — and of earth, wood, or water.",
      },
      "15-18": {
        vi: "Siết chỗ tiếp xúc giữa loài và môi trường. Chi tiết phục vụ ý, không phủ kín.",
        en: "Tighten contact points between species and habitat. Detail serves the idea, doesn’t fill every inch.",
      },
    },
    exercise: {
      vi: "Lên màu chi tiết trên bài đã có màu cơ bản. Giữ ý Ecosystem Engineers đọc được từ xa.",
      en: "Add detail color on the base-colored piece. Keep the Ecosystem Engineers idea readable from afar.",
    },
    difficulty: {
      "6-9": {
        vi: "Một điểm chi tiết chính; giữ màu lớn buổi 4.",
        en: "One main detail focus; keep session 4’s big colors.",
      },
      "10-14": {
        vi: "Có chất bề mặt ở loài và ở môi trường.",
        en: "Surface quality on both species and habitat.",
      },
      "15-18": {
        vi: "Chi tiết nằm ở chỗ tiếp xúc và điểm nhìn chính.",
        en: "Detail sits at contact points and the main gaze path.",
      },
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
      vi: "Đánh giá, chỉnh sửa và gửi tranh",
      en: "Critique, revise & submit",
    },
    subtitle: {
      vi: "Buổi ngắn — không mở ý mới",
      en: "Short session — no new ideas",
    },
    wildPhases: ["reflect", "submit"],
    note: {
      vi: "Hoàn thiện bài → giáo viên chấm và góp ý → sửa và duyệt cuối → phụ huynh nộp form cá nhân (hạn 23:59 16/2/2027 giờ Anh / 06:59 17/2/2027 giờ VN).",
      en: "Finish the piece → teacher grades and gives notes → revise and final approve → parent submits the individual form (deadline 23:59 16 Feb 2027 UK / 06:59 17 Feb 2027 VN).",
    },
    theory: [
      {
        vi: "Buổi ngắn: không mở ý mới. Giữ một bài Ecosystem Engineers hoàn thiện.",
        en: "Short session: no new concept. Keep one finished Ecosystem Engineers artwork.",
      },
      {
        vi: "Học sinh không tự kiểm / tự chấm. Giáo viên xem bài, chấm theo thang riêng và góp ý sửa.",
        en: "Learners do not self-check or self-score. The teacher reviews, grades on the teacher scale, and gives revision notes.",
      },
      {
        vi: "Sau khi giáo viên duyệt bài cuối và chụp/scan: điền About the Artist / About the Artwork; phụ huynh nộp form cá nhân.",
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
      "6-9": {
        vi: "Sửa 1–2 chỗ giáo viên góp ý; ảnh nộp rõ, đủ sáng; phụ huynh giữ form cá nhân.",
        en: "Fix 1–2 spots the teacher noted; clear bright photo; parent keeps the individual form ready.",
      },
      "10-14": {
        vi: "Chỉnh theo góp ý giáo viên; đủ họ tên, tuổi tại 16/2/2027, quốc tịch cho form cá nhân.",
        en: "Revise from teacher feedback; have name, age on 16 Feb 2027, nationality for the individual form.",
      },
      "15-18": {
        vi: "Khép bài sau duyệt cuối; file + About the Artist/Artwork sẵn sàng trên form cá nhân.",
        en: "Close the piece after final approval; file + About the Artist/Artwork ready for the individual form.",
      },
    },
    exercise: {
      vi: "Hoàn thiện bài → chờ giáo viên góp ý → sửa theo góp ý → duyệt cuối + chụp/scan → phụ huynh nộp form cá nhân.",
      en: "Finish the piece → wait for teacher feedback → revise → final approval + photo/scan → parent submits the individual form.",
    },
    difficulty: {
      "6-9": {
        vi: "Sửa đúng chỗ được góp ý; ảnh rõ.",
        en: "Fix the noted spots; clear photo.",
      },
      "10-14": {
        vi: "Chỉnh sửa xong; đủ thông tin học viên.",
        en: "Revisions done; learner info complete.",
      },
      "15-18": {
        vi: "File + hồ sơ sẵn sàng gửi trước hạn.",
        en: "File + paperwork ready before the deadline.",
      },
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
