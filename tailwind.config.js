/** إعداد بناء Tailwind — يُنتج public/assets/css/tailwind.css */
module.exports = {
  content: [
    './resources/views/**/*.php',
    './public/assets/js/**/*.js',
    './app/**/*.php'
  ],
  theme: {
    extend: {
      fontFamily: { sans: ['Cairo', 'sans-serif'] },
      colors: {
        brand: {
          50: '#fdf5f7', 100: '#fbe8ed', 200: '#f7d0dc',
          300: '#f0a9bd', 400: '#e5799b', 500: '#d7527c',
          600: '#bf3560', 700: '#9f264b', 800: '#842240',
          900: '#6f1f39', 950: '#3f0e1e'
        }
      }
    }
  },
  plugins: []
};
