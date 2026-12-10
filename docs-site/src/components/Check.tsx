/** A green tick: supported, included, done. */
export default function Check({label = 'Yes'}: {label?: string}) {
  return (
    <svg className="cat-check" viewBox="0 0 20 20" width="20" height="20" role="img" aria-label={label}>
      <circle cx="10" cy="10" r="10" fill="#dcfce7" />
      <path d="M5.8 10.4l2.8 2.8 5.6-6" fill="none" stroke="#15803d" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  );
}
