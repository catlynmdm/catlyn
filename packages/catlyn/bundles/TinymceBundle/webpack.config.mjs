import Encore from '@symfony/webpack-encore';

if (!Encore.isRuntimeEnvironmentConfigured()) {
    Encore.configureRuntimeEnvironment(process.env.NODE_ENV || 'dev');
}

let webpackConfigs = [];

const standardConfigs = [
    {
        bundleFolderName: "TinymceBundle",
        name: "tinymce",
        bundleName: "catlyntinymce",
        configName: "catlynTinymce",
        copyFiles: [
            {
                from: "node_modules/tinymce/skins",
                to: "skins/[path]/[name].[ext]",
                // TinyMCE 8 also ships the skins as .ts sources, which we do not need
                pattern: /\.(css|js)$/
            },
            {
                from: "node_modules/tinymce/plugins/help/js",
                to: "plugins/help/js/[path]/[name].[ext]"
            },
        ]
    }
]

for (const par of standardConfigs) {

    Encore.reset();

    Encore

        // directory where compiled assets will be stored
        .setOutputPath(`public/build`)
        .setOutputPath(`public/build/${par.name}`)
        // public path used by the web server to access the output path
        .setPublicPath(`/bundles/${par.bundleName}/build/${par.name}`)

        .setManifestKeyPrefix(`${par.bundleFolderName}/build`)


        .addEntry(par.name, `./public/assets/${par.name}.js`)

        // When enabled, Webpack "splits" your files into smaller pieces for greater optimization.
        .splitEntryChunks()
        // keep Encore's copyFiles() entry out of the split chunks: it would leave an unused
        // chunk whose name depends on the directory the build runs in
        .configureSplitChunks((splitChunks) => {
            splitChunks.chunks = (chunk) => chunk.name !== '_tmp_copy';
        })

        // will require an extra script tag for runtime.js
        // but, you probably want this, unless you're building a single-page app
        .enableSingleRuntimeChunk()
        .cleanupOutputBeforeBuild()

        .enableSourceMaps(!Encore.isProduction())
    ;

    if(par.copyFiles) {
        Encore.copyFiles(par.copyFiles);
    }

    let encoreConfig = await Encore.getWebpackConfig();
    encoreConfig.name = par.configName;

    webpackConfigs.push(encoreConfig);

}

export default webpackConfigs;
