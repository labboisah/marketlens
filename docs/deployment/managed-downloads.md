# Managed desktop downloads

The Platform serves prepared ZIPs from its configured `downloads` disk.
Application-Version Management has no file upload: it selects a complete
prepared package already on that disk, and the application, version, channel,
and architecture are filled automatically.

## Ownership and no-upload policy

Business Server and Business App source/builds belong to their standalone
repositories. The Platform owns the release catalog and the prepared
distribution files. A trusted Windows build/release job publishes the signed
installer to the Platform downloads disk and creates the immutable package
directory; the admin screen only publishes release policy and metadata for a
package that is already present. Do not send large installers or ZIPs through
Livewire, commit generated binaries to any repository, or place release files
under `public/`.

The downloads disk must be writable by the release-publishing process, readable
by the Platform, and preserved across Platform deployments. Verify the installer
signature and product version before packaging; the package manifest records
SHA-256 and size for both the installer and ZIP. Never replace an existing
version directory: publish a new version so existing URLs and checksums continue
to identify the same bytes.

## VPS storage and SSH transfer

The `downloads/` payload is intentionally ignored by Git. Do not add installers,
release ZIPs, or generated package manifests to Git or Git LFS. Installing Git
LFS on a VPS does not transfer untracked or ignored package files.

For release-based VPS deployments, set `DOWNLOADS_PATH` in the Platform's
runtime environment to a persistent directory outside individual release
directories, for example `/var/lib/marketlens/downloads`. The `downloads` disk
uses that path; if it is unset, local development uses the repository's
`downloads/` directory. After changing the runtime configuration, run
`php artisan optimize:clear`.

Build and verify the signed installer on the trusted build machine, then run
the release publisher there. It creates the complete package, including
`release.json`. The desktop build's Squirrel `RELEASES` file is not this
Platform manifest and is not sufficient for package discovery. Copy the
complete application/channel/version/architecture directory to the matching
path under `DOWNLOADS_PATH` using SSH/SCP or an equivalent authenticated
artifact transfer. The Platform only lists packages whose manifest, installer,
ZIP, recorded sizes, and checksums validate.

Example from Windows PowerShell after publishing a package locally:

    $sshTarget = 'deploy@your-vps'
    $remoteDownloads = '/var/lib/marketlens/downloads'
    $application = 'business-app'
    $channel = 'beta'
    $version = '2.3.1'
    $architecture = 'x64'
    $remoteParent = "$remoteDownloads/$application/$channel/$version"
    ssh $sshTarget "mkdir -p '$remoteParent'"
    scp -r ".\downloads\$application\$channel\$version\$architecture" "${sshTarget}:$remoteParent/"

Replace the example application and version with the package you just
published. Configure the Platform's `DOWNLOADS_PATH` to the same persistent
directory, then refresh cached configuration before checking Application-Version
Management.

Public links stay the same:
- /downloads/business-server
- /downloads/business-app

Each ZIP contains the Windows installer, START-HERE.md, REQUIREMENTS.md and setup-templates.zip. Electron and the application runtime are bundled; end users do not install development tools. The current 2.2.0 Windows x64 packages use development signing and the beta channel.

## Folder layout

downloads/
  business-server/beta/2.2.0/x64/
    release.json
    business-server-2.2.0-x64-setup.exe
    business-server-2.2.0-x64.zip
  business-app/beta/2.2.0/x64/
    release.json
    business-app-2.2.0-x64-setup.exe
    business-app-2.2.0-x64.zip

The files stay outside `public/` and Git. Laravel selects complete packages and verifies package checksums before download. Never place credentials, source databases, private keys, or customer data in this folder. Deploy or persist this folder with the Platform; generated binaries are excluded from Git.

## Updating a release

1. Increase the desktop version and run the project's release checks; build and
   sign its Windows installer.
2. On Windows, run
   [scripts/publish-download-package.ps1](../../scripts/publish-download-package.ps1)
   with `-Application business-server` or `business-app`, `-Installer` pointing
   to the `.exe`, and `-Channel stable` or `beta`. The script verifies the
   installer signature and reads its product version before asking the Platform
   packager to prepare the package. A trusted CI/release job may run the
   equivalent command.
3. Packaging stages a complete version directory and atomically publishes it to the downloads disk. The permanent public link selects the highest stable package for the architecture, or the highest beta when no stable package exists. Internal packages are never selected publicly.
4. To offer an in-app update, open Application-Version Management, select the
   prepared package, set release policy and notes, then publish. Its signed
   update URL serves the matching `.exe`. The public ZIP download works without
   a version-management record.

The existing [build-development-installers.ps1](../../scripts/build-development-installers.ps1) also packages successful builds into this folder. Build and package Server first, then App. It runs readiness tests and uses the previously configured local development certificate.

For packaging on a non-Windows deployment host after signature/version verification by the release pipeline:

    php artisan releases:pack business-server /path/to/setup.exe --release-version=2.2.0 --channel=beta --architecture=x64

Use --release-version, since Laravel reserves --version. Do not overwrite an existing version directory: publish a new version so an outstanding installer URL and checksum continue to identify the same file. Retaining older directories also permits controlled rollback of download availability. Never downgrade a live database to an incompatible executable.

After deploying the new filesystem configuration, refresh any cached Laravel configuration. No database migration is needed for managed download storage.

## Verified delivery on 2026-09-13

Both Windows x64 2.2.0 beta installers were rebuilt and their Authenticode signatures verified on this build account. The public Server ZIP is 126,316,225 bytes and App ZIP is 121,558,223 bytes. Both archives contain exactly the installer, START-HERE.md, REQUIREMENTS.md and setup-templates.zip; embedded installer hashes match the manifests.

Server readiness: 101 passing tests. App readiness: 24 passing tests. Managed packages, version management, release manifests and public setup/download suites passed (31 tests across final runs). The App build recovered from a transient download connection reset. Both public download routes were checked on marketlens.test.

These are development-signed beta downloads, not a completed production pilot or automatic update rollout. No version policy was published in the database and no client installation was changed. A release administrator can now select either prepared package without uploading a file.
