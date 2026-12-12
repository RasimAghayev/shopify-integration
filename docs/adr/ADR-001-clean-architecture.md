# ADR-001: Adopt Clean Architecture layering

Status: Accepted

Context: Need maintainable separation between domain, application, infrastructure, presentation.

Decision: Use Domain/Application/Infrastructure/Presentation with dependency inversion.

Consequences: Testable use cases; infrastructure implements ports.