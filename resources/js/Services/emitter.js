import mitt from 'mitt'

// One bus for the whole page. An extension bundle that ends up with its own copy of this module
// still gets the instance the app is already using, rather than a second bus nobody listens to.
window.__mixpostEmitter ??= mitt()

export default window.__mixpostEmitter
