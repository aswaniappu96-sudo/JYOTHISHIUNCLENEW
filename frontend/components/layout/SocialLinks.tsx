export const SOCIAL_FALLBACK = {
  instagram: "https://www.instagram.com/maharshiom",
  facebook: "https://www.facebook.com/maharshiom",
  youtube: "https://www.youtube.com/@maharshiom",
};

function InstagramIcon({ line = false }: { line?: boolean }) {
  return (
    <svg viewBox="0 0 24 24" className={line ? "h-4 w-4" : "h-[18px] w-[18px]"} fill="none" aria-hidden>
      <rect x="5" y="5" width="14" height="14" rx="4" stroke="currentColor" strokeWidth="1.7" />
      <circle cx="12" cy="12" r="3.15" stroke="currentColor" strokeWidth="1.7" />
      <circle cx="16.35" cy="7.7" r="0.9" fill="currentColor" />
    </svg>
  );
}

function FacebookIcon({ line = false }: { line?: boolean }) {
  if (line) {
    return (
      <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
        <path
          d="M16 7.4H13.2c-1.8 0-3 1.3-3 3V17.6M8 12.2h6.4"
          stroke="currentColor"
          strokeWidth="1.8"
          strokeLinecap="round"
          strokeLinejoin="round"
        />
      </svg>
    );
  }
  return (
    <svg viewBox="0 0 24 24" className="h-[18px] w-[18px]" fill="currentColor" aria-hidden>
      <path d="M14.2 21v-7.1h2.4l.4-2.8h-2.8V9.3c0-.8.2-1.4 1.4-1.4H17V5.4c-.2 0-1.1-.1-2.1-.1-2.1 0-3.5 1.3-3.5 3.6v2.2H8.8v2.8h2.6V21h2.8Z" />
    </svg>
  );
}

function YouTubeIcon({ line = false }: { line?: boolean }) {
  if (line) {
    return (
      <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" aria-hidden>
        <rect x="4.2" y="7.2" width="15.6" height="9.6" rx="2.4" stroke="currentColor" strokeWidth="1.7" />
        <path d="M10.4 10.1v3.8L14.6 12l-4.2-1.9Z" fill="currentColor" />
      </svg>
    );
  }
  return (
    <svg viewBox="0 0 24 24" className="h-[18px] w-[18px]" fill="currentColor" aria-hidden>
      <path d="M21.6 8.2a2.7 2.7 0 0 0-1.9-1.9C18 6 12 6 12 6s-6 0-7.7.3A2.7 2.7 0 0 0 2.4 8.2 28 28 0 0 0 2.1 12a28 28 0 0 0 .3 3.8 2.7 2.7 0 0 0 1.9 1.9C6 18 12 18 12 18s6 0 7.7-.3a2.7 2.7 0 0 0 1.9-1.9 28 28 0 0 0 .3-3.8 28 28 0 0 0-.3-3.8ZM10 15.1V8.9L15.2 12 10 15.1Z" />
    </svg>
  );
}

const LINKS = [
  {
    key: "instagram" as const,
    label: "Instagram",
    className: "bg-[linear-gradient(135deg,#f9ce34_0%,#ee2a7b_52%,#6228d7_100%)]",
    Icon: InstagramIcon,
  },
  {
    key: "facebook" as const,
    label: "Facebook",
    className: "bg-[#1877F2]",
    Icon: FacebookIcon,
  },
  {
    key: "youtube" as const,
    label: "YouTube",
    className: "bg-[#FF0000]",
    Icon: YouTubeIcon,
  },
];

export function SocialLinks({
  instagram,
  facebook,
  youtube,
  className = "",
  iconClassName = "h-8 w-8",
  variant = "brand",
}: {
  instagram?: string;
  facebook?: string;
  youtube?: string;
  className?: string;
  iconClassName?: string;
  variant?: "brand" | "gold";
}) {
  const hrefs = {
    instagram: instagram || SOCIAL_FALLBACK.instagram,
    facebook: facebook || SOCIAL_FALLBACK.facebook,
    youtube: youtube || SOCIAL_FALLBACK.youtube,
  };
  const gold = variant === "gold";

  return (
    <div className={`flex items-center ${gold ? "gap-2.5" : "gap-1.5"} ${className}`}>
      {LINKS.map(({ key, label, className: tone, Icon }) => (
        <a
          key={key}
          href={hrefs[key]}
          target="_blank"
          rel="noreferrer"
          aria-label={label}
          title={label}
          className={
            gold
              ? "inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 border-[#e5c378] bg-transparent text-[#e5c378] transition hover:bg-[#e5c378]/15"
              : `inline-flex ${iconClassName} items-center justify-center rounded-full text-white shadow-[0_6px_16px_rgba(0,0,0,0.28)] ring-2 ring-white/80 transition hover:scale-110 ${tone}`
          }
        >
          <Icon line={gold} />
        </a>
      ))}
    </div>
  );
}
