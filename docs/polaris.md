# POLARIS

# Table of Contents

<!-- toc -->

- [System Requirements](#system-requirements)
- [Installation](#installation-on-linux)
  * [Install ILIAS](#install-ilias)
  * [Install POLARIS](#install-polaris)
- [Configuration](#configuration)
  * [ILIAS Learning Record Store (LRS)](#configuration-ilias-lrs)
  * [POLARIS](#configure-polaris)

<!-- tocstop -->

<a name="system-requirements"></a>
# System Requirements

* ILIAS 9
* POLARIS 1.2.x

<a name="installation-on-linux"></a>
# Installation

<a name="ilias"></a>
## ILIAS

For detailled installation instructions of ILIAS see: [ILIAS Installation](https://github.com/ILIAS-eLearning/ILIAS/blob/release_11/docs/configuration/install.md).

<a name="polaris"></a>
## POLARIS

For installation instructions of POLARIS see: [POLARIS Documentation](https://git.rwth-aachen.de/polaris/rights-engine/-/blob/main/README.md?ref_type=heads).

<a name="configuration"></a>
# Configuration

<a name="configuration-ilias-lrs"></a>
## ILIAS Learning Record Store

### Authentication
* Endpoint: https://yourpolaris.org/xapi
* Key / Login: token (please note: literally the string "token", not a token/secret!)
* Secret: Access token from POLARIS for your ILIAS system from POLARIS -> Providers

### Options for Data Security
We have tested the transfer of xAPI statements from ILIAS to POLARIS with 2 main settings:

* using the emailadress for user identification
* random id combined with a unique ilias platform id formatted as an e-mail address

<a name="configuration-polaris"></a>
## POLARIS

### POLARIS Provider Schema

A basic provider schema for an ILIAS installation is provided. See [ILIAS Provider Schema Example](./docs/polaris_ilias_schema_example.json).

NOTE: This schema is not meant to be used in ANY production environment. It is to be used for testing purposes only. You MUST CHANGE the ILIAS system id (see anonymousActorNames) in the schema to fit your ILIAS installation.
