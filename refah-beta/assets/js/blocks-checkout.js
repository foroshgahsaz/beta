const settings = window.wc.wcSettings.getSetting('refah_beta_data', {});
const label = settings.title || 'رفاه بتا';
const Content = () => wp.element.createElement('div', { dir: 'rtl' }, settings.description || '');

window.wc.wcBlocksRegistry.registerPaymentMethod({
  name: 'refah_beta',
  label,
  content: Object.assign(() => Content(), { displayName: 'RefahBetaContent' }),
  edit: Object.assign(() => Content(), { displayName: 'RefahBetaContentEdit' }),
  canMakePayment: () => true,
  ariaLabel: label,
  supports: { features: settings.supports || ['products'] },
});