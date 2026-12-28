# ErodiaPE PHP binaries & PHP build scripts for PocketMine-MP
[![Build status](https://github.com/ErodiaPE/PHP-Binaries/actions/workflows/main.yml/badge.svg)](https://github.com/ErodiaPE/PHP-Binaries/actions/workflows/main.yml)

## Prebuilt binaries
### Actively updated "latest" URLs
- [PM5 default](https://github.com/ErodiaPE/PHP-Binaries/releases/tag/pm5-latest)
- [PM5 PHP 8.2](https://github.com/ErodiaPE/PHP-Binaries/releases/tag/pm5-php-8.2-latest) (Deprecated)
- [PM5 PHP 8.3](https://github.com/ErodiaPE/PHP-Binaries/releases/tag/pm5-php-8.3-latest) (Deprecated)
- [PM5 PHP 8.4](https://github.com/ErodiaPE/PHP-Binaries/releases/tag/pm5-php-8.4-latest)
- [PM5 PHP 8.5](https://github.com/ErodiaPE/PHP-Binaries/releases/tag/pm5-php-8.5-latest) (PM5 default)
- [PM5 PHP 8.6](https://github.com/ErodiaPE/PHP-Binaries/releases/tag/pm5-php-8.6-latest) (Experimental!)

The recommended PHP 8.5 archives for Linux x86-64 (glibc) and Windows x64 load [worldgen 0.1.5](https://github.com/ErodiaPE/ext-worldgen/releases/tag/0.1.5) automatically. Extract the entire `bin` folder next to the ErodiaPE PHAR and keep the bundled `php.ini`. Run `bin/php7/bin/php --ri worldgen` or `bin\php\php.exe --ri worldgen` to check. Overworld, Nether and End work without Java. TerraformGenerator requires the [optional Java engine](https://github.com/ErodiaPE/ext-worldgen/blob/0.1.5/INSTALL.md).

Linux x86-64 PHP 8.1–8.4 dynamic builds also include worldgen. Android, static builds, PHP 8.6 and other Windows versions have no matching module. See the bundled `worldgen/notices` for third-party terms.

### Legacy binaries, no longer updated
- [PM4 PHP 8.0](https://github.com/axolotl-pm/PHP-Binaries/releases/tag/pm4-php-8.0-latest) (default for PM 4.0+)
- [PM4 PHP 8.1](https://github.com/axolotl-pm/PHP-Binaries/releases/tag/pm4-php-8.1-latest) (default for PM 4.21+)
- [PM4 PHP 8.2](https://github.com/axolotl-pm/PHP-Binaries/releases/tag/pm4-php-8.2-latest) (never officially supported, but works in PM 4.12+)
- [PM5 PHP 8.0](https://github.com/axolotl-pm/PHP-Binaries/releases/tag/pm5-php-8.0-latest) (default for PM 5.0 alpha)
- [PM5 PHP 8.1](https://github.com/axolotl-pm/PHP-Binaries/releases/tag/pm5-php-8.1-latest) (default for PM 5.0+)

## compile.sh

Bash script used to compile PHP on MacOS and Linux platforms. Make sure you have ``make autoconf automake libtool m4 wget getconf gzip bzip2 bison g++ git cmake pkg-config re2c ca-certificates unzip sha256sum``.

### Recommendations (Best performance & stability on a dedicated Linux server)

Prebuilt releases are compiled with generic `-march=x86-64 -mtune=skylake` so they run on any 64-bit CPU. `libdeflate`, `zlib-ng`, and `OpenSSL` already use runtime CPUID dispatch (AVX2 / AES-NI / SHA-NI / NEON), so prebuilt binaries get most of the native library wins.

Compiling **directly on your target Linux server without `-t`** enables `-march=native -mtune=native`, which additionally optimizes the PHP Zend VM, LevelDB (hardware SSE4.2 CRC32C + linearizable async writes), and our C++ extensions (`chunkutils2`, `chunklight`, `packetbatch`, `nbt`, `morton`, `encoding`) for your exact CPU (typically +5–15% CPU gain with zero stability risk; `fastnoise` keeps `-ffp-contract=off` so chunk generation stays bit-identical):

```bash
# Recommended production build (PHP 8.5, native CPU flags, GD2, separated debug symbols)
./compile.sh -j "$(nproc)" -g -P5 -D -z 8.5
```

- **Why omit `-t`?** Passing `-t linux64` forces generic `-march=x86-64`. Omitting `-t` uses `-march=native -mtune=native`. Do **not** copy a `-march=native` binary to a server with an older CPU.
- **Why `-D`?** Keeps full `-O2` optimizations and strips symbols into `bin-debug/` (zero runtime cost), so any segfault can still be diagnosed with `gdb`.
- **Why `-g`?** Includes `ext-gd2` for plugins that generate images/maps (remove `-g` if none of your plugins use GD).
- **Speeding up rebuilds:** add `-c ./download_cache -l ./lib_cache` when rebuilding repeatedly on the same machine.

#### OPcache JIT tuning (`bin/php7/bin/php.ini`)

PHP 8.4+ compiles the rewritten **IR JIT** into OPcache, disabled by default (`opcache.jit=off`) for maximum stability under ZTS (`pmmpthread`):

| Mode in `php.ini` | Stability under ZTS | Performance | When to use |
|---|---|---|---|
| `opcache.jit=off` | Highest (battle-tested) | Fast (all C++/ASM extensions active) | Production baseline |
| `opcache.jit=function`<br>`opcache.jit_buffer_size=128M` | High on PHP 8.4/8.5 (no cross-function trace guards) | ~1.5–1.8× faster hot PHP loops | **Recommended first JIT step** after 24–48h staging test |
| `opcache.jit=tracing`<br>`opcache.jit_buffer_size=128M` | Medium (most ZTS JIT crashes happen here) | Up to ~2.6× faster PHP generation | Only after soaking `function` and verifying `/timings` still shows PHP CPU bottlenecks |

- Never enable JIT on PHP 8.1–8.3 (legacy DynASM JIT has known ZTS crashes).
- When running multiple servers on the same Windows host with different JIT settings, ensure each server has a distinct `opcache.cache_id` (Windows builds default to `opcache.cache_id=PHP_BINARY`).

### Common pitfalls
- Avoid using the script in directory trees containing spaces. Some libraries don't like trying to be built in directory trees containing spaces, e.g. `/home/user/my folder/pocketmine-mp/` might experience problems.
- Avoid directory trees containing special (non-English) symbols. For example, `Développement` might cause issues.

### Additional notes
#### Mac OSX (native compile)
- Most dependencies can be installed using Homebrew
- You will additionally need `glibtool` (GNU libtool, xcode libtool won't work)

#### Android 64-bit (cross-compile)
- Only aarch64 targets are supported for Android cross-compile.
- The `aarch64-linux-musl` toolchain is required. You can compile and install it using https://github.com/axolotl-pm/musl-cross-make (PMMP fork includes musl-libc patches for DNS resolver config path and increasing stack size limit for LevelDB)

| Script flags | Description                                                                                                 |
|--------------|-------------------------------------------------------------------------------------------------------------|
| -c           | Uses the folder specified for caching downloaded tarballs, zipballs etc.                                    |
| -d           | Compiles with debugging symbols and disables optimizations (slow, but useful for debugging segfaults)       |
| -D           | Compiles with separated debugging symbols, but leaves optimizations enabled (used for distributed binaries) |
| -g           | Will compile GD2                                                                                            |
| -j           | Set make threads to #                                                                                       |
| -l           | Uses the folder specified for caching compilation artifacts (useful for rapid rebuild and testing)          |
| -n           | Don't remove sources after completing compilation                                                           |
| -s           | Will compile everything statically                                                                          |
| -t           | Set target                                                                                                  |
| -v           | Enable Valgrind support in PHP                                                                              |
| -x           | Specifies we are doing cross-compile                                                                        |
| -P           | Set target to the specified major PocketMine-MP version specified (currently only `5` is supported)         |
| -z           | PHP version to build, e.g `8.2` (optional, if not specified, will be auto-selected by PM version)           |
| -r           | php-src git ref (branch, tag or commit) to build instead of the default for the selected PHP version        |

### Example:

| Target          | Arguments                         |
|-----------------|-----------------------------------|
| linux64         | ``-t linux64 -j4 -P5``            |
| linux64, PM4    | ``-t linux64 -j4 -P4``            |
| mac64           | ``-t mac-x86-64 -j4 -P5``         |
| android-aarch64 | ``-t android-aarch64 -x -j4 -P5`` |

## windows-compile-vs.ps1

Uses Visual Studio toolsets to compile PHP binaries on Windows.
You need to install `git`, `cmake` and Visual Studio 2019 to use this script.

This script doesn't accept parameters, but the following environment variables are influential:

| Variable | Description                                                                                                         |
| -------- |---------------------------------------------------------------------------------------------------------------------|
| `PHP_DEBUG_BUILD`  | Disables optimisations and builds PHP with detailed debugging information (useful for debugging segfaults)|
| `SOURCES_PATH`     | Where to put the downloaded sources for compilation                                                       |
| `PM_VERSION_MAJOR` | Major version of PocketMine-MP to build for (currently only `5` is supported)                             |
| `PHP_VERSION_BASE` | PHP version to build, e.g `8.2` (optional, if not specified, will be auto-selected by PM version)         |
| `PHP_JIT_SUPPORT`  | Whether to compile with OPcache JIT, set to `1` for yes                                                   |
| `PHP_GIT_REV`      | php-src git ref (branch, tag or commit) to build instead of the default for the selected PHP version      |

## For developers: Version info sources
### Libraries

| Link to package | Needed for | Notes |
|:----------------|:-----------|:------|
| [zlib-ng](https://github.com/zlib-ng/zlib-ng/tags) | SIMD-accelerated drop-in zlib (`--zlib-compat`) for LevelDB & compression | |
| [gmp](https://gmplib.org/) | Big integer math for Bedrock packet encryption | Hosted at [DependencyMirror](https://github.com/pmmp/DependencyMirror/releases) to avoid service outages |
| [curl](https://github.com/curl/curl/releases) | Web requests | |
| [libyaml](https://github.com/yaml/libyaml/releases) | Parsing YAML config files | |
| [leveldb](https://github.com/pmmp/leveldb/commits/mojang-compatible/) | Bedrock world support | Custom version based on google/leveldb with minimum required changes to support MCPE worlds |
| [libxml](https://gitlab.gnome.org/GNOME/libxml2/-/releases) | XML parsing support for UPnP | Hosted at [DependencyMirror](https://github.com/pmmp/DependencyMirror/releases) to avoid service outages |
| [libpng](https://sourceforge.net/projects/libpng/files/libpng16/) | php-gd, plugin use only | Hosted at [DependencyMirror](https://github.com/pmmp/DependencyMirror/releases) to avoid service outages |
| [libjpeg](https://ijg.org/) | php-gd, plugin use only | Hosted at [DependencyMirror](https://github.com/pmmp/DependencyMirror/releases) to avoid service outages |
| [openssl](https://github.com/openssl/openssl/releases) | Bedrock packet encryption, secure web requests | |
| [libzip](https://github.com/nih-at/libzip/releases) | Resource packs | |
| [sqlite3](https://sqlite.org/download.html) | Plugin use only | Hosted at [DependencyMirror](https://github.com/pmmp/DependencyMirror/releases) to avoid service outages |
| [libdeflate](https://github.com/ebiggers/libdeflate/blob/master/NEWS.md) | Faster alternative to zlib for network use | |
| [pthreads4w](https://sourceforge.net/projects/pthreads4w/files/) | Needed by ext-pmmpthread on Windows | Hosted at [DependencyMirror](https://github.com/pmmp/DependencyMirror/releases) to avoid service outages |

### PHP & extensions

| Link to package | Needed for | Notes |
|:----------------|:-----------|:------|
| [PHP](https://www.php.net/releases/?json&version=8.2) | Everything | Replace 8.2 in the URL with your chosen version |
| [pmmpthread](https://github.com/axolotl-pm/ext-pmmpthread/releases) | PHP threading | |
| [yaml](https://github.com/php/pecl-file_formats-yaml/tags) | YAML config parsing | Yes, the mix of - and _ is intentional. Don't ask me. |
| [leveldb](https://github.com/ErodiaPE/php-leveldb/commits/pmmp-mojang-compatible/) | Bedrock world support | Custom fork with `LEVELDB_ZLIB_RAW_COMPRESSION` and linearizable FIFO `writeAsync()` / `flushAsync()` |
| [chunkutils2](https://github.com/ErodiaPE/ext-chunkutils2) | `PalettedBlockArray` and `LightArray` (with palette compaction optimization & bounds fixes) | |
| [chunklight](https://github.com/ErodiaPE/ext-chunklight) | Native C++ block & sky light calculation and live propagation | |
| [fastnoise](https://github.com/ErodiaPE/ext-fastnoise) | Native C++ deterministic 3D simplex noise | |
| [worldgen](https://github.com/ErodiaPE/ext-worldgen) | Bedrock terrain, structures and biomes | See platform support above |
| [packetbatch](https://github.com/ErodiaPE/ext-packetbatch) | Native C++ outbound & inbound packet framing, libdeflate compression/decompression, and AES-256-CTR encryption/decryption | |
| [nbt](https://github.com/ErodiaPE/ext-nbt) | Native C++ NBT encoder & decoder (`LittleEndian`, `Network`, `BigEndian`) | |
| [xdebug](https://github.com/xdebug/xdebug/releases) | Debugging | Not needed for production |
| [igbinary](https://github.com/igbinary/igbinary/releases) | Faster serialization, mostly for moving stuff between threads | Non-essential, could be ditched if necessary |
| [crypto](https://github.com/bukka/php-crypto/tags) | Bedrock packet encryption | |
| [recursionguard](https://github.com/axolotl-pm/ext-recursionguard/releases) | Debugging | Not needed for production |
| [libdeflate](https://github.com/axolotl-pm/ext-libdeflate/releases) | Faster network compression | Non-essential but provides significant performance advantage over zlib |
| [morton](https://github.com/axolotl-pm/ext-morton) | Packing X/Z and X/Y/Z coordinates into ints in a format suitable for PHP array keys | Needed for performance |
| [xxhash](https://github.com/axolotl-pm/ext-xxhash/releases) | Not currently used | Could be replaced by `hash()` in recent versions of PHP but this extension has much better performance |
| [arraydebug](https://github.com/axolotl-pm/ext-arraydebug/tags) | Debugging array hash collisions | |
| [encoding](https://github.com/axolotl-pm/ext-encoding/releases) | Disk & network data encoding & decoding | Significantly faster alternative to [BinaryUtils](https://github.com/pmmp/BinaryUtils) |

### Misc

| Link to package | Needed for | Notes |
|:----------------|:-----------|:------|
| [php-sdk-binary-tools](https://github.com/php/php-sdk-binary-tools/releases) | Building PHP on Windows | |
