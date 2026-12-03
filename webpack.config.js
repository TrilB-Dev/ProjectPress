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
  'admin.ajax': './src/Assets/js/admin.ajax.js',

  'wpoverride': './src/Assets/scss/wpoverride.scss',
  'admin.chart': './src/Assets/js/admin.chart.js',

  'admin.datatables': [
    './src/Assets/js/admin.datatables.js',
    './src/Assets/scss/admin.datatables.scss',
  ],
};

const fontAwesomeEntries = {
  'admin.plugins.fontawesome.icon-picker': [
    './src/Includes/Plugins/FontAwesome/Assets/js/admin.plugins.fontawesome.icon-picker.js',
    './src/Includes/Plugins/FontAwesome/Assets/scss/admin.plugins.fontawesome.icon-picker.scss',
  ],
  'admin.plugins.fontawesome': [
    './src/Includes/Plugins/FontAwesome/Assets/js/admin.plugins.fontawesome.js',
  ],
};
const tinyMCEEntries = {
  'tinymce': [
    './src/Includes/Plugins/TinyMCE/Assets/js/tinymce.js',
    './src/Includes/Plugins/TinyMCE/Assets/scss/tinymce.scss',
  ],
};

const spdxEntries = {
  'admin.plugins.spdx': [
    './src/Includes/Plugins/SPDX/Assets/js/admin.plugins.spdx.js',
  ],
};

const jsDirectory = path.resolve(__dirname, 'src/Assets/js');
fs.readdirSync(jsDirectory)
  .filter((file) => /^admin\.[^.]+\.js$/.test(file) && file !== 'admin.ui.js')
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
          {
            loader: 'css-loader',
            options: {
              url: false,
              import: false,
            },
          },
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
        use: [
          MiniCssExtractPlugin.loader,
          {
            loader: 'css-loader',
            options: {
              url: false,
              import: false,
            },
          },
        ],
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
        },
        {
          from: 'node_modules/datatables.net-bs5/js/dataTables.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-bs5/css/dataTables.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/dataTables.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-autofill-bs5/js/autoFill.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/autoFill.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-autofill-bs5/css/autoFill.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/autoFill.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-buttons-bs5/js/buttons.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/buttons.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/buttons.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-colreorder-bs5/js/colReorder.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/colReorder.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-colreorder-bs5/css/colReorder.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/colReorder.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-columncontrol-bs5/js/columnControl.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/columnControl.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-columncontrol-bs5/css/columnControl.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/columnControl.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-fixedcolumns-bs5/js/fixedColumns.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/fixedColumns.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-fixedcolumns-bs5/css/fixedColumns.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/fixedColumns.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-fixedheader-bs5/js/fixedHeader.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/fixedHeader.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-fixedheader-bs5/css/fixedHeader.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/fixedHeader.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-keytable-bs5/js/keyTable.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/keyTable.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-keytable-bs5/css/keyTable.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/keyTable.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/responsive.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/responsive.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-rowgroup-bs5/js/rowGroup.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/rowGroup.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-rowgroup-bs5/css/rowGroup.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/rowGroup.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-rowreorder-bs5/js/rowReorder.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/rowReorder.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-rowreorder-bs5/css/rowReorder.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/rowReorder.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-scroller-bs5/js/scroller.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/scroller.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-scroller-bs5/css/scroller.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/scroller.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-searchbuilder-bs5/js/searchBuilder.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/searchBuilder.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-searchbuilder-bs5/css/searchBuilder.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/searchBuilder.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-select-bs5/js/select.bootstrap5.min.js',
          to: 'src/Assets/dist/js/dataTables/select.bootstrap5.min.js',
        },
        {
          from: 'node_modules/datatables.net-select-bs5/css/select.bootstrap5.min.css',
          to: 'src/Assets/dist/css/dataTables/select.bootstrap5.min.css',
        },
        {
          from: 'node_modules/datatables.net-datetime/dist/dataTables.dateTime.min.js',
          to: 'src/Assets/dist/js/dataTables/dataTables.dateTime.min.js',
        },
        {
          from: 'node_modules/datatables.net-datetime/dist/dataTables.dateTime.min.css',
          to: 'src/Assets/dist/css/dataTables/dataTables.dateTime.min.css',
        }
      ]),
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
  },
  {
    ...shared,
    entry: spdxEntries,
    output: {
      path: path.resolve(__dirname, 'src/Includes/Plugins/SPDX/Assets/dist'),
      filename: 'js/[name].js',
      clean: true,
    },
    plugins: [
      new MiniCssExtractPlugin({ filename: 'css/[name].css' }),
    ],
  }
];
