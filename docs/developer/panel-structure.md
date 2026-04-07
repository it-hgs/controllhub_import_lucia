# Developer Panel Structure

## Panel Configuration

| Setting | Value |
|---------|-------|
| **Panel ID** | `developer` |
| **Path** | `/developer` |
| **Brand** | DOME Docs |
| **Color** | Amber |
| **Provider** | `DeveloperPanelProvider.php` |

## Resources (2)

| Resource | Model | Purpose |
|----------|-------|---------|
| `TableDocumentationResource` | DomeDocTable | Table documentation CRUD |
| `WorkflowResource` | DomeDocWorkflow | Workflow documentation CRUD |

## Pages (10)

| Page | Path | Purpose |
|------|------|---------|
| `DocumentationDashboard` | `/developer` | Main documentation page |
| `ConceptsList` | `/developer/concepts` | List architecture concepts |
| `ConceptView` | `/developer/concepts/{slug}` | View concept detail |
| `ErdsList` | `/developer/erds` | List ERD diagrams |
| `ErdView` | `/developer/erds/{slug}` | View ERD with Mermaid |
| `ModuleDetail` | `/developer/modules/{class}` | Module inspection |
| `TableDocumentationView` | `/developer/tables/{name}` | View table doc |
| `TablesList` | `/developer/tables` | List all tables |
| `WorkflowsList` | `/developer/workflows` | List all workflows |
| `WorkflowView` | `/developer/workflows/{slug}` | View workflow detail |

## Navigation Groups

```php
->navigationGroups([
    'Documentation',
    'Database',
])
```

## File Structure

```
app/Filament/Developer/
├── Pages/
│   ├── ConceptsList.php
│   ├── ConceptView.php
│   ├── DocumentationDashboard.php
│   ├── ErdsList.php
│   ├── ErdView.php
│   ├── ModuleDetail.php
│   ├── TableDocumentationView.php
│   ├── TablesList.php
│   ├── WorkflowsList.php
│   └── WorkflowView.php
└── Resources/
    ├── TableDocumentationResource.php
    └── WorkflowResource.php
```

## Models Used

| Model | Table | Purpose |
|-------|-------|---------|
| `DomeDocTable` | `dome_doc_tables` | Table documentation |
| `DomeDocWorkflow` | `dome_doc_workflows` | Workflow documentation |
| `DomeDocConcept` | `dome_doc_concepts` | Concept documentation |
| `DomeDocErd` | `dome_doc_erds` | ERD diagrams |
| `DomeDocForm` | `dome_doc_forms` | Form documentation |

## Mermaid Integration

ERD diagrams menggunakan Mermaid.js:

```php
// In ErdView.php
public function getMermaidDiagram(): string
{
    return $this->erd->mermaid;
}
```

Rendered via JavaScript:
```javascript
mermaid.initialize({ startOnLoad: true });
```

---

**Last Updated:** April 2026
