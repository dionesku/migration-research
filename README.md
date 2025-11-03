# **Migration Research Hub System**

**The Migration Research Hub (Hub) is a tool for getting an overview of knowledge on migration. It aims to be the go-to resource for systematic knowledge accumulation and collaborative knowledge management in migration studies.**

---

## **General Overview**

From the technical point of view, the software is a metadata-database of various items - from journal articles to projects to datasets, books, book-chapters, all types of research are indexed and handily categorised according to the taxonomy of migration studies. These resources can be filtered and/or sorted using the metadata that describes these items. The interface is pretty straightforward, respecting the UI patterns of these types of applications.

Metadata is gathered in the items database both by user contributions and by automated means, due to the partnerships established with Clarivate Web of Science, CrossRef, Scopus, and other platforms providing bibliographic metadata. The Hub’s Research Database has progressively expanded its content to include more than 120,000 migration-related items (journal articles, books, book chapters, research projects, datasets, doctoral dissertations, etc).

Additionally, more than 2,700 migration experts have already registered in the international and multidisciplinary Expert Database through which the Hub allows scholars from all over the world to share their profiles and academic contributions with the broader migration research community.

---

## **Technical Description**

The application uses the October CMS framework as both the Content Management System (backend) and the frontend framework. The CMS allows the definition and customisation of all the different content types required by the application, each with its own custom data fields and validation rules. The content can be added in 2 ways:

manually from the CMS admin area
automatically by querying various APIs (Web of Science, Crossref, Scopus, Unpaywall, KCMD, etc.)

In order for the system to perform these automatic API queries, it uses the concept of crawlers, which are pieces of scripts/functionality that can be run both from the backend and automatically via crons, and perform all the necessary operations to get the data in:

- query the remote sources
- parse and clean the received information
- use automatic algorithms to filter out the data that doesn’t fit in the application scope
- map original information structure to the internal data structure
- use various algorithms to deduplicate the data
- use predefined logic to taxonomise the data

In order to allow for faceted search and filtering on the frontend, the data is indexed inside an ElasticSearch database, which is kept in sync with the CMS (MySQL) database via various scripts. Using ElasticSearch, the frontend interrogations are both semantic and fast.

The application also implements a basic data analysis module that allows users to generate various charts and graphs on different criteria (Years, Content Types, Topics, Publishers, and Countries) based on all the data or by applying faceted filters. The charts are generated using the integrated Amcharts library.

On the frontend, there is also an integration with Dimensions.ai for querying and displaying Dimensions Badges for each piece of content on the site.


---

## **Deployment**
Follow these steps to deploy the Migration Research Hub platform:

**Prerequisites:** 
- PHP 7 & Compose v1
- a MySQL database 
- an ElasticSearch database 

**Steps to set up the application locally** 
- clone the Git repo 
- set up the MySQL credentials in config/local/database.php 
- set up the ElasticSearch server info in config/local/elasticsearch.php 
- set up an .env file in the root of the application with these entries at a minimum 
	APP_ENV=local
	APP_DEBUG=true
	APP_URL=<local_url>
- manually import the sample database 
- run “composer install” in your local terminal to set up all the PHP packages 
- run the corresponding commands via an API manager (e.g. Postaman) against the ElasticSearch database to create the necessary DB, indexes and aliases 
- run the following commands (to be provided) in the terminal in order to sync the ElasticSearch database 
- access the site frontend and the configured URL  
- access the site backend at the /backend URI using user: admin / pass: to-be-provided 


---

## **License**

This work is licensed under the Creative Commons Attribution-NonCommercial 4.0 International License (CC BY-NC 4.0).
- ✅ Free for academic and research use  
- ✅ You may share and adapt with prior permission  
- ❌ Commercial use is not permitted without prior permission

You are free to use this work for non-commercial purposes of academic and research use. You are free to share and adapt this work for non-commercial purposes, provided that prior permission is given.

Commercial use is not permitted without prior permission.

Full license text: https://creativecommons.org/licenses/by-nc/4.0/legalcode

---

## **User documentation**
The following documentation is available:
- Tutorial (user documentation) - https://migrationresearch.com/help
- Introduction to the Hub (user documentation) - https://migrationresearch.com/about#faq

---
## **Testing and support**

**Testing**

During the development of the hub, continuous user-acceptance testing has been conducted. Feedback has been collected from a variety of academic and non-academic users  from various sectors, disciplines. Recurring patterns have been extracted and reported to the development team, mainly over email but also using centralising systems such as Google Sheets and/or other issue-tracking systems (Trello). The functionalities and UI have been improved, taking into account these reports and by solving all the reported issues.


**Support**

For questions or technical support, contact:
bogdan@youngminds.ro or https://migrationresearch.com/feedback 
