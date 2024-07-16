# Project Setup Guide for Windows with XAMPP

This guide will help you set up and run your project on a Windows environment using XAMPP.

## Technical Requirements
1. PHP 7.4
2. MySql 5

## Prerequisites

1. [XAMPP](https://sourceforge.net/projects/xampp/files/XAMPP%20Windows/7.4.33/xampp-windows-x64-7.4.33-0-VC15-installer.exe/download) download and install on your machine. 
2. Git installed on your machine. You can download it from [Git Official Website](https://git-scm.com/).

## Clone the Project

Open a command prompt and navigate to the directory where you want to clone your project. Then, run the following command:

```bash
git clone {{github_url}}
```
## Setup of Code

1. Open a XAMPP Controll Panel and start the php and mysql services
2. Click on admin button in mysql row
3. After opening phpMyAdmin in browser need to import database from folder ```assets\db_backup\kreed.sql``` 
4. Now go to  ```C:\xampp_7_4\htdocs``` path and clone a project from github or copy your code to ```htdocs``` folder
5. Now go to the browser and type in URL section ```localhost/{{replace_with_your_folder_name}}```