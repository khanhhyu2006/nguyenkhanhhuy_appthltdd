const { withAndroidManifest } = require('@expo/config-plugins');

/** Bật HTTP cho APK preview dùng backend LAN; production nên dùng HTTPS. */
module.exports = function withPreviewLanHttp(config, { enabled = false } = {}) {
  if (!enabled) {
    return config;
  }

  return withAndroidManifest(config, (modConfig) => {
    const application = modConfig.modResults.manifest.application?.[0];
    if (application) {
      application.$['android:usesCleartextTraffic'] = 'true';
    }
    return modConfig;
  });
};
