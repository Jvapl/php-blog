<?php

// -- ERROR MSGS --
const ERROR_MSG_TITLE = "Title is missing or too much characters";
const ERROR_MSG_CONTENT = "Content is missing or too much characters";
const ERROR_MSG_IMG = 'The image is too large (200MB MAX)';
const ERROR_MSG_IMG_TYPE = 'Please upload a JPEG, PNG or GIF image';
const ERROR_MSG_UPLOAD = 'The upload failed';
const ERROR_MSG_UPLOAD_DIR = 'Could not create the upload directory';
const ERROR_MSG_UPLOAD_IMG = 'Could not save the uploaded image';
const ERROR_MSG_SAVING_POST = 'Something went wrong while saving post';
const ERROR_MSG_GET_DATA = "Couldn't get data from database";
const ERROR_MSG_GET_ID = "Couldn't get id fron index.php";

const ERROR_MSG_REGISTER_NAME = "Name is missing or too much characters";
const ERROR_MSG_REGISTER_EMAIL = "Email is missing or not a valid email";
const ERROR_MSG_REGISTER_PASSWORD = "Password missing or not a valid passord";
const ERROR_MSG_REGISTER_PASSWORD_MATCH = "Password confirmation error";
const ERROR_MSG_REGISTER_EMAIL_EXITS = "This email is already in use";

const ERROR_MSG_LOGIN = "Couln't login";
const ERROR_MSG_PASSWORD_EMAIL_INCORRECT = 'Email or password is incorrect';
const ERROR_MSG_EMAIL_FORMAT = "Invalid email format";
const ERROR_MSG_UNABLE_LOGIN = 'Unable to log in right now. Please try again.';
const ERROR_MSG_CSRF = "CSRF Token isn't valid";

const DUMMY_PASSWORD_HASH = '$2y$12$q7855tVz4OyhmyTRdkoXYOpULsI/aGpkqwGkPFTMEXswfuolUHpMG';
const MSG_LOGOUT = "You are now logged out.";
const MSG_POST_EDITED = 'Post edited successfully!';
const MSG_POST_CREATED = 'Post created successfully!';
