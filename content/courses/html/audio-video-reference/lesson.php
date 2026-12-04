<h2>Understand the topic</h2>
<p>Audio and video elements share the HTMLMediaElement interface. Properties include currentTime, duration, paused, muted, volume, and playbackRate. Methods include play(), pause(), and load(). Playback is asynchronous and can be rejected by browser policy, so handle the promise returned by play(). Wait for suitable metadata before relying on duration or seeking.</p>
<h2>Worked example</h2>
<pre><code>const video = document.querySelector(&quot;video&quot;);
video.addEventListener(&quot;loadedmetadata&quot;, () =&gt; console.log(video.duration));
async function startPlayback() {
  try {
    await video.play();
  } catch (error) {
    console.log(&quot;Playback requires a supported source and an allowed user action.&quot;);
  }
}</code></pre>
<p>This source requires an actual video element with a valid media source. Connect startPlayback to a deliberate user control if you build a custom player.</p>
<h2>Practice</h2>
<p>Write code that pauses playback and reduces the audio volume to one half.</p>
<details><summary>Show a suggested answer</summary><pre><code>video.pause();
video.volume = 0.5;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not ignore play() rejections or replace native controls with inaccessible custom controls.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
