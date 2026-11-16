// Đợt 24: bảng emoji của editor và ô bình luận (như nút Emoji của Asana). Danh sách gọn các emoji hay dùng, mỗi cái kèm
// từ khóa tiếng Anh để tìm; không thêm thư viện.
export const EMOJI = [
    ['😀', 'grinning smile happy'], ['😃', 'smiley happy'], ['😄', 'smile laugh'], ['😁', 'grin'], ['😆', 'laughing'], ['😅', 'sweat smile'],
    ['😂', 'joy tears laugh'], ['🙂', 'slight smile'], ['😉', 'wink'], ['😊', 'blush'], ['😍', 'heart eyes love'], ['🥰', 'love'],
    ['😘', 'kiss'], ['😎', 'cool sunglasses'], ['🤩', 'star struck'], ['🥳', 'party'], ['🤔', 'thinking'], ['🤨', 'raised eyebrow'],
    ['😐', 'neutral'], ['🙄', 'eye roll'], ['😴', 'sleep'], ['😮', 'wow open mouth'], ['😲', 'astonished'], ['😢', 'cry sad'],
    ['😭', 'sob cry'], ['😤', 'triumph'], ['😡', 'angry'], ['🤯', 'mind blown'], ['😱', 'scream'], ['😬', 'grimace'],
    ['🤗', 'hug'], ['🤝', 'handshake deal'], ['👍', 'thumbs up yes like'], ['👎', 'thumbs down no'], ['👏', 'clap'], ['🙌', 'raised hands'],
    ['🙏', 'pray thanks please'], ['💪', 'muscle strong'], ['👋', 'wave hello bye'], ['👌', 'ok'], ['✌️', 'victory peace'], ['🤞', 'fingers crossed luck'],
    ['👀', 'eyes look'], ['🧠', 'brain'], ['❤️', 'heart love red'], ['🧡', 'orange heart'], ['💛', 'yellow heart'], ['💚', 'green heart'],
    ['💙', 'blue heart'], ['💜', 'purple heart'], ['💯', 'hundred perfect'], ['🔥', 'fire hot'], ['✨', 'sparkles'], ['⭐', 'star'],
    ['🎉', 'tada party celebrate'], ['🎊', 'confetti'], ['🎁', 'gift'], ['🏆', 'trophy win'], ['🥇', 'first medal'], ['🎯', 'target goal'],
    ['🚀', 'rocket launch'], ['💡', 'idea bulb'], ['📌', 'pin'], ['📎', 'paperclip attach'], ['📝', 'memo note write'], ['📚', 'books study'],
    ['📖', 'book read'], ['🎓', 'graduation school'], ['💻', 'laptop computer'], ['🖥️', 'desktop'], ['📱', 'phone'], ['📅', 'calendar date'],
    ['⏰', 'alarm clock'], ['⏳', 'hourglass wait'], ['✅', 'check done yes'], ['☑️', 'ballot check'], ['❌', 'cross no wrong'], ['⚠️', 'warning'],
    ['❗', 'exclamation important'], ['❓', 'question'], ['🔔', 'bell notify'], ['🔒', 'lock'], ['🔑', 'key'], ['🐛', 'bug'],
    ['🛠️', 'tools fix'], ['⚙️', 'gear settings'], ['📈', 'chart up growth'], ['📉', 'chart down'], ['📊', 'bar chart'], ['💬', 'speech comment'],
    ['☕', 'coffee'], ['🍕', 'pizza'], ['🍀', 'clover luck'], ['🌟', 'glowing star'], ['☀️', 'sun'], ['🌙', 'moon night'],
];

// Emoji khớp chữ tìm (theo từ khóa), giữ thứ tự
export const findEmoji = (q) => {
    const s = (q || '').trim().toLowerCase();
    return s ? EMOJI.filter(([, k]) => k.split(' ').some((w) => w.startsWith(s))) : EMOJI;
};
