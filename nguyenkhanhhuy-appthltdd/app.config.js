const appJson = require('./app.json');

/** Cho phép HTTP chỉ khi cấu hình API preview dùng địa chỉ http:// trong mạng LAN. */
module.exports = ({ config }) => {
  const apiUrl = (process.env.EXPO_PUBLIC_RENTAL_API_URL || '').trim();
  const allowLanHttp = process.env.EXPO_ALLOW_LAN_HTTP === 'true' && /^http:\/\//i.test(apiUrl);

  return {
    ...appJson.expo,
    ...config,
    plugins: [
      ...(appJson.expo.plugins || []),
      ['./plugins/with-preview-lan-http', { enabled: allowLanHttp }],
    ],
  };
};
