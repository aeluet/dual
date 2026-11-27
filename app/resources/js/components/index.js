/**
 * Alpine.data() components. Under the CSP evaluator, any logic beyond simple
 * property access / method calls must live here, never inline in x-data="{...}"
 * with arrow functions. Each epic may add a file in this folder and register it below.
 */
import counter from './counter';

export function registerComponents(Alpine) {
    Alpine.data('counter', counter);
}
