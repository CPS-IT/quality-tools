# Project Detection

CPSIT Quality Tools needs the project root to find the configuration, the scan paths and the vendor directory with the tool binaries. This page describes how the project root is determined.

## How Project Detection Works

1. **Environment variable**: if `QT_PROJECT_ROOT` is set to an existing directory, that directory is the project root.
2. **Filesystem traversal**: otherwise qt starts in the current working directory and moves upward. The first directory that contains a `composer.json` is the project root.

The content of `composer.json` is not checked. qt does not look for TYPO3 dependencies, and an unreadable or invalid `composer.json` still marks the project root.

The project root is determined once per command run.

### Step-by-Step Example

```
Current directory: /path/to/project/packages/your-extension

1. QT_PROJECT_ROOT is not set
2. /path/to/project/packages/your-extension/composer.json: not found
3. /path/to/project/packages/composer.json: not found
4. /path/to/project/composer.json: found
5. Project root: /path/to/project
```

If `packages/your-extension/` has its own `composer.json`, the extension directory becomes the project root. The tool commands then fail, because that directory has no vendor directory:

```
Vendordirectorynotfound Error (7001): Could not detect vendor directory for project: /path/to/project/packages/your-extension. Tried: Composer APIs, composer.json parsing, environment variables, and standard locations.
```

Run qt from the project root or set `QT_PROJECT_ROOT` in that case.

## Directory Traversal Details

### Maximum Search Levels

qt checks the start directory and up to 9 parent directories (10 directories in total). If none of them contains a `composer.json`, detection fails.

The traversal also stops at the filesystem root.

### Search Path Example

Starting from: `/home/user/projects/mysite/packages/extension/src/Controller/`

Search order:
1. `/home/user/projects/mysite/packages/extension/src/Controller/composer.json`
2. `/home/user/projects/mysite/packages/extension/src/composer.json`
3. `/home/user/projects/mysite/packages/extension/composer.json`
4. `/home/user/projects/mysite/packages/composer.json`
5. `/home/user/projects/mysite/composer.json` - project root found here

## Supported Project Structures

### Standard TYPO3 Composer Project

```
your-project/
|-- composer.json           # Project root
|-- vendor/
|-- config/
|   |-- sites/
|   `-- system/
|-- packages/               # Custom packages
|   |-- sitepackage/
|   `-- custom-extension/
`-- var/
```

### Monorepo with Multiple TYPO3 Sites

```
monorepo/
|-- site-a/
|   |-- composer.json       # Project root for site-a
|   |-- vendor/
|   |-- config/
|   `-- packages/
|-- site-b/
|   |-- composer.json       # Project root for site-b
|   |-- vendor/
|   |-- config/
|   `-- packages/
`-- shared/
```

Run qt inside `site-a/` or `site-b/`. Each site needs its own vendor directory with qt installed. If the monorepo root has a `composer.json` too, a command run directly in `shared/` takes the monorepo root.

## Environment Variable Override

### Using QT_PROJECT_ROOT

Set `QT_PROJECT_ROOT` to skip the traversal:

```bash
# Set for current session
export QT_PROJECT_ROOT=/path/to/project
vendor/bin/qt lint:phpstan

# Set for single command
QT_PROJECT_ROOT=/path/to/project vendor/bin/qt lint:phpstan
```

### When to Use Override

Use the environment variable when:
- The nearest `composer.json` is not the one of the project, e.g. in an extension directory
- Running from outside the project directory
- The project root is more than 9 levels above the current directory

### Override Validation

The value is only used if it is an existing directory. qt does not check its content. If the directory does not exist, the variable is ignored without a message and the traversal runs instead.

## Error Handling

### Detection Failure

When no `composer.json` is found, the command stops with this error:

```
Unexpected Error: Composer project root not found. Please run this command from within a Composer project directory, or set the QT_PROJECT_ROOT environment variable.
```

`qt --version`, `qt list` and `qt help` work without a project root.

### Common Causes and Solutions

| Problem | Cause | Solution |
|---------|-------|----------|
| No composer.json found | No `composer.json` in the current directory or its parents | Run qt inside the project, or set `QT_PROJECT_ROOT` |
| Too deeply nested | Current directory more than 9 levels below the project root | Use `QT_PROJECT_ROOT` or run closer to the root |
| Wrong project root | A `composer.json` in a subdirectory (e.g. an extension) is found first | Run qt from the project root, or set `QT_PROJECT_ROOT` |
| `QT_PROJECT_ROOT` ignored | The directory does not exist | Check the path |

## Debugging Detection Issues

qt does not print the detection steps. Check the project structure manually:

```bash
# Check if composer.json exists in the current directory
ls -la composer.json

# Check current directory
pwd

# Check the environment variable
echo $QT_PROJECT_ROOT
```

`qt config:show` prints the resolved configuration of the detected project, and `-v` shows more details for errors.

## Best Practices

1. **Run from the project root**: the nearest `composer.json` decides the project root
2. **Keep composer.json in the project root**: with `vendor/` next to it
3. **Use QT_PROJECT_ROOT in CI**: when jobs do not start in the project root
