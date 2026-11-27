# ADR-0005 · Code organised by domain with invokable actions

- **Status:** accepted (plan ADR-05, spec §6.2)
- **Decision:** `app/Domain/<Context>/{Models,Actions,Enums,Events,Observers,Support,Notifications,Exceptions}`. Actions are `final` invokable classes resolved from the container. Controllers and Livewire components only validate, authorise and delegate. `App\Models\User` stays in the default place (Fortify, Sanctum-style conventions).
- **Enforced by:** `tests/Arch/ArchitectureTest.php` (actions final, domain does not depend on HTTP/Livewire, explicit `$fillable`, …).
