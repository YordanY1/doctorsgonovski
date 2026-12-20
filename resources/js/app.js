import './bootstrap';
import './tracking';
import './booking';

// Puts the self-hosted fonts in the Vite manifest, so the layout can preload them.
import.meta.glob(['../fonts/**']);
