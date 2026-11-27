// Demo component used by the CSP spike page (/dev/csp-spike).
export default () => ({
    count: 0,
    open: false,
    increment() {
        this.count++;
    },
    toggle() {
        this.open = !this.open;
    },
    get label() {
        return `${this.count}`;
    },
});
