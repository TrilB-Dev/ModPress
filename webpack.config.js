const path = require('path');
const fs = require('fs');
const { copyFileSync, mkdirSync, readFileSync, writeFileSync } = require('fs');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');

class CopyUnprocessedAssetPlugin {
  constructor(patterns) {
    this.patterns = patterns;
  }

  apply(compiler) {
    compiler.hooks.afterEmit.tap('CopyUnprocessedAssetPlugin', () => {
      this.patterns.forEach(({ from, to }) => {
        const src = path.resolve(__dirname, from);
        const dest = path.resolve(__dirname, to);

        mkdirSync(path.dirname(dest), { recursive: true });

        if (path.basename(dest) === 'bs-country-data.min.css') {
          const css = readFileSync(src, 'utf8').replace(/url\(\s*['"]?\.\.\/images\//g, 'url(../../images/');
          writeFileSync(dest, css);
          return;
        }

        copyFileSync(src, dest);
      });
    });
  }
}

const entries = {
  bootstrap: [
    './src/Assets/js/bootstrap.js',
    './src/Assets/scss/bootstrap.scss',
  ],

  'admin.ui': [
    './src/Assets/js/admin.ui.js',
    './src/Assets/scss/admin.ui.scss'
  ],
  'admin.dashboard': './src/Assets/js/admin.dashboard.js',
  'admin.page': './src/Assets/js/admin.page.js',
  'admin.plugins': './src/Assets/js/admin.plugins.js',
  'admin.settings': './src/Assets/js/admin.settings.js',
  'admin.tools': './src/Assets/js/admin.tools.js',
  'admin.wpmedia': './src/Assets/js/admin.wpmedia.js',
  'admin.mod.groups': './src/Assets/js/admin.mod.groups.js',
  'admin.mod.changelogs': './src/Assets/js/admin.mod.changelogs.js',
  'admin.mod.files': './src/Assets/js/admin.mod.files.js',
  'admin.mod.mods': './src/Assets/js/admin.mod.mods.js',
  'admin.mod.tags': './src/Assets/js/admin.mod.tags.js',
  'admin.ajax': './src/Assets/js/admin.ajax.js',
  'admin.chart': './src/Assets/js/admin.chart.js',
  'admin.datatables': [
    './src/Assets/js/admin.datatables.js',
    './src/Assets/scss/admin.datatables.scss',
  ],

  'wpoverride': './src/Assets/scss/wpoverride.scss'
};

const fontAwesomeEntries = {
  'fontawesome.icon-picker': [
    './src/Includes/Plugins/FontAwesome/Assets/js/fontawesome.icon-picker.js',
    './src/Includes/Plugins/FontAwesome/Assets/scss/fontawesome.icon-picker.scss',
  ],
  'admin.plugins.fontawesome': [
    './src/Includes/Plugins/FontAwesome/Assets/js/admin.plugins.fontawesome.js',
  ]
};
const tinyMCEEntries = {
  'tinyMCE': [
    './src/Includes/Plugins/TinyMCE/Assets/js/tinymce.js',
    './src/Includes/Plugins/TinyMCE/Assets/scss/tinymce.scss',
  ],
};

const jsDirectory = path.resolve(__dirname, 'src/Assets/js');
fs.readdirSync(jsDirectory)
  .filter((file) => /^admin\.[^.]+\.js$/.test(file) && file !== 'admin.ui.js' && file !== 'admin.datatables.js')
  .forEach((file) => {
    const page = file.match(/^admin\.([^.]+)\.js$/)[1];
    const entry = [`./src/Assets/js/${file}`];
    entries[`admin.${page}`] = entry;
  });

const shared = {
  mode: process.env.NODE_ENV === 'development' ? 'development' : 'production',
  devtool: process.env.NODE_ENV === 'development' ? 'source-map' : false,
  module: {
    rules: [
      {
        test: /\.scss$/,
        use: [
          MiniCssExtractPlugin.loader,
          'css-loader',
          {
            loader: 'sass-loader',
            options: {
              api: 'modern',
              sassOptions: {
                quietDeps: true,
                includePaths: [path.resolve(__dirname, 'src/Assets/scss')],
              },
            },
          },
        ],
      },
      {
        test: /\.css$/,
        use: [MiniCssExtractPlugin.loader, 'css-loader'],
      },
      {
        test: /\.js$/,
        exclude: /node_modules/,
        type: 'javascript/auto',
      },
    ],
  },
  optimization: { splitChunks: false },
};

module.exports = [
  {
    ...shared,
    entry: entries,
    output: {
      path: path.resolve(__dirname, 'src/Assets/dist'),
      filename: 'js/[name].js',
      clean: true,
    },
    plugins: [
      new MiniCssExtractPlugin({ filename: 'css/[name].css' }),
      new CopyUnprocessedAssetPlugin([
        {
          from: 'node_modules/@crestapps/bootstrap-select/dist/css/bootstrap-select.min.css',
          to: 'src/Assets/dist/css/bootstrap-select.min.css',
        },
        {
          from: 'node_modules/@crestapps/bootstrap-select/dist/js/bootstrap-select.min.js',
          to: 'src/Assets/dist/js/bootstrap-select.min.js',
        },
        {
          from: 'node_modules/@trilbdev/bootstrap-select-country-data/dist/js/bs-country-data.min.js',
          to: 'src/Assets/dist/js/bs-country-data.min.js',
        },
        {
          from: 'node_modules/@trilbdev/bootstrap-select-country-data/dist/css/bs-country-data.min.css',
          to: 'src/Assets/dist/css/bs-country-data.min.css',
        }
      ]),
    ],
  },
  {
    ...shared,
    entry: entries,
    output: {
      path: path.resolve(__dirname, 'src/Assets/dist'),
      filename: 'js/[name].js',
      clean: false,
    },
    plugins: [
      new MiniCssExtractPlugin({ filename: 'css/[name].css' }),
    ],
  },
  {
    ...shared,
    entry: fontAwesomeEntries,
    output: {
      path: path.resolve(__dirname, 'src/Includes/Plugins/FontAwesome/Assets/dist'),
      filename: 'js/[name].js',
      clean: true,
    },
    plugins: [
      new MiniCssExtractPlugin({ filename: 'css/[name].css' }),
    ],
  },
  {
    ...shared,
    entry: tinyMCEEntries,
    output: {
      path: path.resolve(__dirname, 'src/Includes/Plugins/TinyMCE/Assets/dist'),
      filename: 'js/[name].js',
      clean: true,
    },
    plugins: [
      new MiniCssExtractPlugin({ filename: 'css/[name].css' }),
    ],
  }
];
