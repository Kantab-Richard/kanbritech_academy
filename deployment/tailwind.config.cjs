module.exports = {
  content: ['./public/**/*.php', './public/assets/js/**/*.js', './content/courses/**/*.{php,html}'],
  darkMode: 'class',
  safelist: ['from-orange-500', 'to-amber-500', 'from-sky-500', 'to-blue-600', 'from-yellow-400', 'from-indigo-500', 'to-violet-600', 'from-emerald-500', 'to-teal-500', 'from-cyan-400', 'to-sky-500', 'from-lime-500', 'to-green-600', 'from-blue-500', 'to-indigo-700', 'from-fuchsia-500', 'to-purple-600', 'from-slate-600', 'to-slate-900', 'to-cyan-500'],
  theme: { extend: {
    boxShadow: { glow: '0 20px 60px rgba(37, 99, 235, 0.25)' },
    animation: { floaty: 'floaty 10s ease-in-out infinite' },
    keyframes: { floaty: { '0%, 100%': { transform: 'translateY(0px)' }, '50%': { transform: 'translateY(-10px)' } } }
  } }
};
