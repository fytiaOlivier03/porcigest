from django.urls import path

from .views import authenticate, profile


urlpatterns = [
    path("authenticate", authenticate, name="internal-authenticate"),
    path("profile", profile, name="internal-profile"),
]
